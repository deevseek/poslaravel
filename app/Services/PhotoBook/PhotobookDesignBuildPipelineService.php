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
        $existingSchema = $design->design_schema;

        try {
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
            $photoFrameCount = collect($pages)->sum(fn (array $page) => count($page['frames'] ?? []));

            if ($photoFrameCount < 1) {
                throw new RuntimeException('Parser IDML tidak menemukan frame foto.');
            }

            if (count($pages) < 1) {
                throw new RuntimeException('Schema desain tidak memiliki halaman.');
            }

            $withBackground = 0;
            foreach ($pages as &$page) {
                $pageNumber = (int) ($page['page_number'] ?? 0);
                if ($pageNumber > 0 && ! empty($pagePreviews[$pageNumber])) {
                    $url = asset('storage/'.ltrim((string) $pagePreviews[$pageNumber], '/'));
                    $page['background_url'] = $url;
                    $page['preview_url'] = $url;
                    $page['background_missing'] = false;
                    $withBackground++;
                }
            }
            unset($page);

            if ($withBackground < (int) ceil(count($pages) * 0.6)) {
                throw new RuntimeException('Preview background belum tersedia di sebagian besar halaman desain.');
            }

            $schema['pages'] = $pages;
            $schema['version'] = '1.0';
            $schema['source'] = 'idml_package';

            $design->update([
                'design_schema' => $schema,
                'design_schema_source' => 'idml_package',
                'design_schema_version' => '1.0',
                'design_schema_generated_at' => now(),
                'design_schema_parser_meta' => $schema['meta'] ?? null,
                'preview_status' => 'ready',
                'schema_status' => 'ready',
                'schema_error' => null,
                'schema_generated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            if (! $force) {
                $design->design_schema = $existingSchema;
            }
            $design->schema_status = 'failed';
            $design->schema_error = $e->getMessage();
            $design->save();
        }

        return $design->fresh();
    }
}

