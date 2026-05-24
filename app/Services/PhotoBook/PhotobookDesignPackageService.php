<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class PhotobookDesignPackageService
{
    public function __construct(private readonly PhotobookPdfPreviewService $pdfPreviewService)
    {
    }

    public function extractPackage(PhotobookContributorDesign $design, UploadedFile $zipFile): PhotobookContributorDesign
    {
        $base = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/package";
        $zipName = 'design-package-'.now()->format('YmdHis').'-'.Str::random(8).'.zip';
        $zipPath = $zipFile->storeAs($base, $zipName, 'public');

        $extractRel = $base.'/extracted';
        $extractAbs = Storage::disk('public')->path($extractRel);
        if (\is_dir($extractAbs)) $this->rrmdir($extractAbs);
        @\mkdir($extractAbs, 0775, true);

        $zip = new ZipArchive();
        $opened = $zip->open(Storage::disk('public')->path($zipPath));
        $errors = [];
        $files = [];
        if ($opened !== true) {
            $errors[] = 'Package tidak valid: ZIP gagal dibuka.';
        } else {
            for ($i=0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);
                if ($this->isUnsafePath($entry)) { $errors[] = 'Package tidak valid: terdeteksi path berbahaya dalam ZIP.'; continue; }
                $entry = ltrim(str_replace('\\','/',$entry), '/');
                if ($entry === '') continue;
                $target = $extractAbs.'/'.$entry;
                $targetDir = dirname($target);
                @\mkdir($targetDir, 0775, true);
                if (str_ends_with($entry,'/')) { @\mkdir($target, 0775, true); continue; }
                $stream = $zip->getStream($zip->getNameIndex($i)); if (! $stream) continue;
                $out = fopen($target, 'w'); stream_copy_to_stream($stream, $out); fclose($stream); fclose($out);
                $files[] = $entry;
            }
            $zip->close();
        }

        $scan = collect($files);
        $idml = $scan->first(fn($f)=>str_ends_with(Str::lower($f), '.idml'));
        $pdf = $scan->first(fn($f)=>str_ends_with(Str::lower($f), '.pdf'));
        $indd = $scan->first(fn($f)=>str_ends_with(Str::lower($f), '.indd'));
        $linksDir = $this->findPackageDirectory($files, 'links');
        $fontsDir = $this->findPackageDirectory($files, 'document fonts');

        if (! $idml) $errors[] = 'Package tidak valid: file IDML tidak ditemukan.';
        if (! $pdf) $errors[] = 'Package tidak valid: file PDF preview tidak ditemukan.';
        if ($scan->filter(fn($f)=>str_ends_with(Str::lower($f), '.idml'))->count() > 1) $errors[] = 'Warning: lebih dari satu file IDML, menggunakan file pertama.';
        if ($scan->filter(fn($f)=>str_ends_with(Str::lower($f), '.pdf'))->count() > 1) $errors[] = 'Warning: lebih dari satu file PDF, menggunakan file pertama.';

        $embeddedLinksCount = 0;
        if ($idml && $linksDir) {
            $embeddedLinksCount = $this->embedPackageLinksIntoIdml(
                $extractAbs.'/'.ltrim($idml, '/'),
                $extractAbs.'/'.ltrim($linksDir, '/'),
            );
        }

        $pdfPagesCount = $pdf ? $this->pdfPreviewService->countPdfPages($extractRel.'/'.$pdf) : 0;

        $payload = [
            'design_package_zip' => $zipPath,
            'package_extract_path' => $extractRel,
            'package_idml_file' => $idml ? $extractRel.'/'.$idml : null,
            'package_pdf_file' => $pdf ? $extractRel.'/'.$pdf : null,
            'package_indd_file' => $indd ? $extractRel.'/'.$indd : null,
            'package_links_path' => $linksDir ? $extractRel.'/'.$linksDir : null,
            'package_fonts_path' => $fontsDir ? $extractRel.'/'.$fontsDir : null,
            'package_status' => ($idml && $pdf && !collect($errors)->contains(fn($e)=>str_contains($e,'tidak valid'))) ? 'extracted' : 'invalid',
            'package_error' => empty($errors) ? null : implode("\n", $errors),
            'package_files' => array_merge($files, $embeddedLinksCount > 0 ? ['__embedded_idml_links_count='.$embeddedLinksCount] : []),
            'package_extracted_at' => now(),
            'schema_status' => 'pending',
            'schema_error' => null,
            'preview_status' => 'none',
            'preview_error' => null,
            'preview_pages_count' => $pdfPagesCount > 0 ? $pdfPagesCount : null,
        ];

        if ($pdfPagesCount > 0 && (int) ($design->schema_pages_count ?? 0) < 1) {
            $payload['total_pages'] = $pdfPagesCount;
            $payload['pages_count_source'] = 'pdf';
        } elseif (empty($design->pages_count_source)) {
            $payload['pages_count_source'] = 'manual';
        }

        $design->fill($payload);
        if ($design->status === 'approved') {
            $design->status = 'pending';
            $design->is_active = false;
        }
        if ($design->package_idml_file && empty($design->idml_file)) $design->idml_file = $design->package_idml_file;
        $design->save();

        return $design->refresh();
    }

    private function findPackageDirectory(array $files, string $directoryName): ?string
    {
        $needle = Str::lower($directoryName);

        foreach ($files as $file) {
            $segments = array_values(array_filter(explode('/', str_replace('\\', '/', $file)), fn ($part) => $part !== ''));
            foreach ($segments as $index => $segment) {
                if (Str::lower($segment) !== $needle) {
                    continue;
                }

                return implode('/', array_slice($segments, 0, $index + 1));
            }
        }

        return null;
    }

    private function embedPackageLinksIntoIdml(string $idmlPath, string $linksPath): int
    {
        if (! is_file($idmlPath) || ! is_dir($linksPath)) {
            return 0;
        }

        $zip = new ZipArchive();
        if ($zip->open($idmlPath) !== true) {
            return 0;
        }

        $count = 0;
        foreach ($this->listFilesRecursive($linksPath) as $assetPath) {
            $extension = Str::lower(pathinfo($assetPath, PATHINFO_EXTENSION));
            if (! in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'tif', 'tiff', 'psd', 'ai', 'eps', 'pdf'], true)) {
                continue;
            }

            $basename = basename($assetPath);
            $zipName = 'Links/'.$basename;
            if ($zip->locateName($zipName) !== false) {
                $zip->deleteName($zipName);
            }
            if ($zip->addFile($assetPath, $zipName)) {
                $count++;
            }
        }

        $zip->close();

        return $count;
    }

    private function listFilesRecursive(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $files = [];
        foreach (scandir($directory) ?: [] as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $directory.'/'.$item;
            if (is_dir($path)) {
                $files = array_merge($files, $this->listFilesRecursive($path));
                continue;
            }
            if (is_file($path)) {
                $files[] = $path;
            }
        }

        return $files;
    }

    private function isUnsafePath(string $path): bool
    {
        $p = str_replace('\\', '/', trim($path));
        return str_contains($p, '../') || str_starts_with($p, '/') || preg_match('/^[a-zA-Z]:\//', $p);
    }

    private function rrmdir(string $dir): void
    {
        if (!\is_dir($dir)) return;
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir.'/'.$item;
            \is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
