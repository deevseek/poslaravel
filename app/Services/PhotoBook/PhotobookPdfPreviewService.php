<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PhotobookPdfPreviewService
{
    public function generateEditorPagePreviewsFromPdfPath(PhotobookContributorDesign $design, string $relativePdfPath, string $targetDir): array
    {
        $pdfPath = $this->normalizePublicPath($relativePdfPath);
        if (! $pdfPath || ! Storage::disk('public')->exists($pdfPath)) {
            throw new RuntimeException('File PDF editor background tidak ditemukan.');
        }

        Storage::disk('public')->makeDirectory($targetDir);

        $output = class_exists('Imagick')
            ? $this->convertWithImagick($pdfPath, $targetDir)
            : $this->convertWithPdftoppm($pdfPath, $targetDir);

        if (empty($output)) {
            throw new RuntimeException('Editor background halaman tidak berhasil dibuat.');
        }

        return $output;
    }

    public function countPdfPages(string $relativePdfPath): int
    {
        $pdfPath = $this->normalizePublicPath($relativePdfPath);
        if (! $pdfPath || ! Storage::disk('public')->exists($pdfPath)) {
            return 0;
        }

        $absolutePath = Storage::disk('public')->path($pdfPath);

        if (class_exists('Imagick')) {
            try {
                $imagick = new \Imagick();
                $imagick->pingImage($absolutePath);
                $pages = $imagick->getNumberImages();
                $imagick->clear();

                if ($pages > 0) {
                    return $pages;
                }
            } catch (\Throwable $e) {
                \Log::warning('Hitung halaman PDF via Imagick gagal.', ['pdf' => $pdfPath, 'error' => $e->getMessage()]);
            }
        }

        try {
            $pdfArg = escapeshellarg($absolutePath);
            $output = $this->safeShellExec("pdfinfo {$pdfArg} 2>/dev/null");
            if (! is_string($output) || trim($output) === '') {
                return 0;
            }

            if (preg_match('/^Pages:\s*(\d+)/mi', $output, $matches) === 1) {
                return max(0, (int) ($matches[1] ?? 0));
            }
        } catch (\Throwable $e) {
            \Log::warning('Hitung halaman PDF via pdfinfo gagal.', ['pdf' => $pdfPath, 'error' => $e->getMessage()]);
        }

        return 0;
    }

    public function generatePagePreviews(PhotobookContributorDesign $design): array
    {
        $pdfPath = $this->resolvePdfPath($design);
        if (! $pdfPath) throw new RuntimeException('File PDF package tidak tersedia.');
        if (! Storage::disk('public')->exists($pdfPath)) throw new RuntimeException('File PDF tidak ditemukan di storage public: '.$pdfPath);

        $pagesDir = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/pages";
        Storage::disk('public')->makeDirectory($pagesDir);

        $output = class_exists('Imagick')
            ? $this->convertWithImagick($pdfPath, $pagesDir)
            : $this->convertWithPdftoppm($pdfPath, $pagesDir);

        if (empty($output)) throw new RuntimeException('Preview halaman tidak berhasil dibuat.');

        $this->syncSchemaBackground($design, $output);

        $design->fill([
            'page_previews' => $output,
            'preview_status' => 'ready',
            'preview_error' => null,
            'preview_generated_at' => now(),
        ])->save();

        return $output;
    }

    private function resolvePdfPath(PhotobookContributorDesign $design): ?string
    {
        foreach ([$design->package_pdf_file, $design->preview_file, $design->source_file] as $candidate) {
            $normalized = $this->normalizePublicPath($candidate);
            if ($normalized && str_ends_with(strtolower($normalized), '.pdf')) return $normalized;
        }
        return null;
    }

    private function convertWithImagick(string $pdfPath, string $pagesDir): array
    {
        try {
            $abs = Storage::disk('public')->path($pdfPath);
            $imagick = new \Imagick();
            $imagick->setResolution(150, 150);
            $imagick->readImage($abs);
            $result = [];
            foreach ($imagick as $i => $page) {
                $page->setImageFormat('jpg');
                $page->setImageCompressionQuality(88);
                $rel = $pagesDir.'/page-'.($i + 1).'.jpg';
                Storage::disk('public')->put($rel, $page->getImageBlob());
                $result[$i + 1] = $rel;
            }
            $imagick->clear();
            return $result;
        } catch (\Throwable $e) {
            return $this->convertWithPdftoppm($pdfPath, $pagesDir, 'Imagick gagal: '.$e->getMessage());
        }
    }

    private function convertWithPdftoppm(string $pdfPath, string $pagesDir, ?string $imagickError = null): array
    {
        $bin = trim((string) $this->safeShellExec('command -v pdftoppm'));
        if ($bin === '') {
            $message = 'poppler-utils/pdftoppm tidak tersedia';
            if ($imagickError) $message = $imagickError.'; '.$message;
            throw new RuntimeException($message);
        }

        $pdfAbs = escapeshellarg(Storage::disk('public')->path($pdfPath));
        $prefix = escapeshellarg(Storage::disk('public')->path($pagesDir.'/page'));
        \exec("{$bin} -jpeg -r 150 {$pdfAbs} {$prefix} 2>&1", $lines, $code);
        if ($code !== 0) throw new RuntimeException('pdftoppm gagal: '.implode("
", $lines));

        $result = [];
        foreach (glob(Storage::disk('public')->path($pagesDir.'/page-*.jpg')) ?: [] as $file) {
            if (preg_match('/page-(\d+)\.jpg$/', $file, $m)) {
                $result[(int) $m[1]] = $pagesDir.'/page-'.$m[1].'.jpg';
            }
        }
        ksort($result);
        return $result;
    }

    private function syncSchemaBackground(PhotobookContributorDesign $design, array $pagePreviews): void
    {
        $schema = $design->design_schema;
        if (! is_array($schema) || ! isset($schema['pages']) || ! is_array($schema['pages'])) return;

        foreach ($schema['pages'] as &$page) {
            $num = (int) ($page['page_number'] ?? 0);
            if ($num > 0 && isset($pagePreviews[$num])) {
                $url = asset('storage/'.ltrim($pagePreviews[$num], '/'));
                $page['background_url'] = $url;
                $page['preview_url'] = $url;
                $page['background_missing'] = false;
            } else {
                $page['background_url'] = $page['background_url'] ?? null;
                $page['preview_url'] = $page['preview_url'] ?? null;
                $page['background_missing'] = true;
            }
        }

        $design->design_schema = $schema;
    }

    private function normalizePublicPath(?string $path): ?string
    {
        if (empty($path)) return null;
        $n = trim($path);
        $n = preg_replace('#^https?://[^/]+/#', '', $n);
        $n = preg_replace('#^/?public/storage/#', '', $n);
        $n = preg_replace('#^/?storage/app/public/#', '', $n);
        $n = preg_replace('#^/?storage/#', '', $n);
        $n = ltrim((string) $n, '/');
        return $n ?: null;
    }

    private function canUseShellExec(): bool
    {
        if (! function_exists('shell_exec')) {
            return false;
        }

        $disabled = array_filter(array_map(
            'trim',
            explode(',', (string) ini_get('disable_functions'))
        ));

        return ! in_array('shell_exec', $disabled, true);
    }

    private function safeShellExec(string $command): ?string
    {
        if (! $this->canUseShellExec()) {
            \Log::warning('shell_exec tidak tersedia untuk proses PhotoBook.', [
                'command' => $command,
                'sapi' => php_sapi_name(),
                'disable_functions' => ini_get('disable_functions'),
            ]);

            return null;
        }

        try {
            return \shell_exec($command);
        } catch (\Throwable $e) {
            \Log::warning('shell_exec gagal dijalankan.', [
                'command' => $command,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
