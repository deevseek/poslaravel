<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PhotobookDesignBuildPipelineService
{
    public function __construct(
        private readonly PhotobookPdfPreviewService $pdfPreviewService,
        private readonly IdmlLayoutParserService $idmlLayoutParserService,
    ) {
    }

    public function build(PhotobookContributorDesign $design, bool $force = false, ?callable $progress = null): PhotobookContributorDesign
    {
        $idmlFile = $design->package_idml_file ?: $design->idml_file;
        $progress && $progress(10, 'Mengecek package desain');

        if (empty($idmlFile)) {
            throw new RuntimeException('File IDML tidak ditemukan dalam package desain.');
        }

        if (empty($design->package_pdf_file)) {
            throw new RuntimeException('PDF preview tidak ditemukan. Upload package ZIP yang berisi file PDF.');
        }

        if ($design->idml_file !== $idmlFile) {
            $design->idml_file = $idmlFile;
            $design->save();
        }

        $progress && $progress(20, 'Mengekstrak package ZIP');
        $progress && $progress(30, 'Membaca PDF preview');
        $pagePreviews = $this->pdfPreviewService->generatePagePreviews($design);
        $progress && $progress(45, 'Membuat preview halaman dari PDF');
        if (count($pagePreviews) < 1) {
            throw new RuntimeException('Preview halaman tidak berhasil dibuat.');
        }

        $progress && $progress(60, 'Membaca struktur IDML');
        $schema = $this->idmlLayoutParserService->parseToSchema($design, null, $pagePreviews, ['allow_out_of_bounds' => $force]);
        $progress && $progress(75, 'Membaca spread, frame, dan text dari IDML');
        $schemaPages = $schema['pages'] ?? [];
        if (count($schemaPages) < 1) {
            throw new RuntimeException('Schema desain tidak memiliki halaman.');
        }

        $photoFrameCount = collect($schemaPages)->sum(fn (array $page) => count($page['frames'] ?? []));
        if ($photoFrameCount < 1) {
            Log::warning('Parser IDML tidak menemukan frame foto; lanjut sebagai background-only template.', [
                'design_id' => $design->id ?? null,
            ]);
        }

        $schemaPagesByNumber = collect($schemaPages)
            ->filter(fn ($page) => is_array($page))
            ->keyBy(fn (array $page) => (int) ($page['page_number'] ?? 0));

        $totalPageCount = max(count($pagePreviews), count($schemaPages));
        $mergedPages = [];

        for ($pageNumber = 1; $pageNumber <= $totalPageCount; $pageNumber++) {
            $schemaPage = $schemaPagesByNumber->get($pageNumber, []);
            $previewPath = $pagePreviews[$pageNumber] ?? null;
            $previewUrl = $previewPath ? asset('storage/'.ltrim((string) $previewPath, '/')) : null;

            $mergedPages[] = array_merge($schemaPage, [
                'page_number' => $pageNumber,
                'background_url' => $previewUrl ?? ($schemaPage['background_url'] ?? null),
                'preview_url' => $previewUrl ?? ($schemaPage['preview_url'] ?? null),
                'background_missing' => empty($previewUrl),
                'frames' => $schemaPage['frames'] ?? [],
                'texts' => $schemaPage['texts'] ?? [],
            ]);
        }

        $progress && $progress(85, 'Menggabungkan background PDF dengan layout IDML');
        $schema['pages'] = $mergedPages;
        $schema['version'] = '1.0';
        $schema['source'] = 'idml_package';
        $schema['meta'] = array_merge($schema['meta'] ?? [], [
            'photo_frames_detected' => $photoFrameCount,
            'text_frames_detected' => collect($schema['pages'] ?? [])->sum(fn (array $page) => count($page['texts'] ?? [])),
        ]);
        if ($photoFrameCount < 1) {
            $schema['meta']['warning'] = 'Tidak ada frame foto terdeteksi; template diproses sebagai background-only.';
        }
        $previewPagesCount = count($pagePreviews);
        $schemaPagesCount = count($schema['pages'] ?? []);

        $totalPages = (int) $design->total_pages;
        $pagesCountSource = (string) ($design->pages_count_source ?: 'manual');
        if ($previewPagesCount > 0) {
            $totalPages = $previewPagesCount;
            $pagesCountSource = 'pdf';
        } elseif ($schemaPagesCount > 0) {
            $totalPages = $schemaPagesCount;
            $pagesCountSource = 'idml';
        }

        $progress && $progress(95, 'Menyimpan design schema');
        $design->update([
            'design_schema' => $schema,
            'design_schema_source' => 'idml_package',
            'design_schema_version' => '1.0',
            'design_schema_generated_at' => now(),
            'design_schema_parser_meta' => $schema['meta'] ?? null,
            'preview_status' => 'ready',
            'preview_error' => null,
            'schema_status' => 'ready',
            'schema_error' => null,
            'schema_generated_at' => now(),
            'schema_pages_count' => $schemaPagesCount > 0 ? $schemaPagesCount : null,
            'preview_pages_count' => $previewPagesCount > 0 ? $previewPagesCount : null,
            'total_pages' => $totalPages,
            'pages_count_source' => $pagesCountSource,
        ]);

        return $design->fresh();
    }
}
