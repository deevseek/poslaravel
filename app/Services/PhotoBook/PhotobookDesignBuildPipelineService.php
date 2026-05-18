<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use RuntimeException;

class PhotobookDesignBuildPipelineService
{
    public function __construct(
        private readonly PhotobookPdfPreviewService $pdfPreviewService,
        private readonly IdmlLayoutParserService $idmlLayoutParserService,
    ) {
    }

    public function build(PhotobookContributorDesign $design, bool $force = false): PhotobookContributorDesign
    {
        $idmlFile = $design->package_idml_file ?: $design->idml_file;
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

        $pagePreviews = $this->pdfPreviewService->generatePagePreviews($design);
        if (count($pagePreviews) < 1) {
            throw new RuntimeException('Preview halaman tidak berhasil dibuat.');
        }

        $schema = $this->idmlLayoutParserService->parseToSchema($design, false, $force);
        $pages = $schema['pages'] ?? [];
        if (count($pages) < 1) {
            throw new RuntimeException('Schema desain tidak memiliki halaman.');
        }

        $photoFrameCount = collect($pages)->sum(fn (array $page) => count($page['frames'] ?? []));
        if ($photoFrameCount < 1) {
            throw new RuntimeException('Parser IDML tidak menemukan frame foto.');
        }

        foreach ($pages as &$page) {
            $pageNumber = (int) ($page['page_number'] ?? 0);
            if ($pageNumber > 0 && ! empty($pagePreviews[$pageNumber])) {
                $url = asset('storage/'.ltrim((string) $pagePreviews[$pageNumber], '/'));
                $page['background_url'] = $url;
                $page['preview_url'] = $url;
                $page['background_missing'] = false;
            }
        }
        unset($page);

        $schema['pages'] = $pages;
        $schema['version'] = '1.0';
        $schema['source'] = 'idml_package';
        $schemaPagesCount = count($pages);
        $previewPagesCount = $this->pdfPreviewService->countPdfPages((string) $design->package_pdf_file);

        $totalPages = $schemaPagesCount > 0
            ? $schemaPagesCount
            : ($previewPagesCount > 0 ? $previewPagesCount : (int) $design->total_pages);
        $pagesCountSource = $schemaPagesCount > 0
            ? 'idml'
            : ($previewPagesCount > 0 ? 'pdf' : 'manual');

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
            'preview_pages_count' => $previewPagesCount > 0 ? $previewPagesCount : ($design->preview_pages_count ?: null),
            'total_pages' => $totalPages,
            'pages_count_source' => $pagesCountSource,
        ]);

        return $design->fresh();
    }
}
