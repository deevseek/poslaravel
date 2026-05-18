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
        $links = $scan->first(fn($f)=>str_contains(Str::lower($f), 'links/'));
        $fonts = $scan->first(fn($f)=>str_contains(Str::lower($f), 'document fonts/'));

        if (! $idml) $errors[] = 'Package tidak valid: file IDML tidak ditemukan.';
        if (! $pdf) $errors[] = 'Package tidak valid: file PDF preview tidak ditemukan.';
        if ($scan->filter(fn($f)=>str_ends_with(Str::lower($f), '.idml'))->count() > 1) $errors[] = 'Warning: lebih dari satu file IDML, menggunakan file pertama.';
        if ($scan->filter(fn($f)=>str_ends_with(Str::lower($f), '.pdf'))->count() > 1) $errors[] = 'Warning: lebih dari satu file PDF, menggunakan file pertama.';

        $pdfPagesCount = $pdf ? $this->pdfPreviewService->countPdfPages($extractRel.'/'.$pdf) : 0;

        $payload = [
            'design_package_zip' => $zipPath,
            'package_extract_path' => $extractRel,
            'package_idml_file' => $idml ? $extractRel.'/'.$idml : null,
            'package_pdf_file' => $pdf ? $extractRel.'/'.$pdf : null,
            'package_indd_file' => $indd ? $extractRel.'/'.$indd : null,
            'package_links_path' => $links ? $extractRel.'/'.explode('/', $links)[0] : null,
            'package_fonts_path' => $fonts ? $extractRel.'/'.explode('/', $fonts)[0].'/'.explode('/', $fonts)[1] : null,
            'package_status' => ($idml && $pdf && !collect($errors)->contains(fn($e)=>str_contains($e,'tidak valid'))) ? 'extracted' : 'invalid',
            'package_error' => empty($errors) ? null : implode("
", $errors),
            'package_files' => $files,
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
