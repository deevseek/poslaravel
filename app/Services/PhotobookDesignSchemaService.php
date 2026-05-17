<?php

namespace App\Services;

use App\Models\PhotobookContributorDesign;

class PhotobookDesignSchemaService
{
    public function generateDefaultSchema(PhotobookContributorDesign $design): array
    {
        [$pageWidth, $pageHeight] = $this->resolvePageDimensions($design);
        $totalPages = max(1, (int) ($design->total_pages ?? 1));

        $pages = [];

        for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++) {
            $pages[] = [
                'page_number' => $pageNumber,
                'background_color' => '#FFFFFF',
                'frames' => $this->buildFrames($pageNumber, $totalPages, $pageWidth, $pageHeight),
                'texts' => [],
            ];
        }

        return [
            'version' => '1.0',
            'unit' => 'px',
            'page_width' => $pageWidth,
            'page_height' => $pageHeight,
            'pages' => $pages,
        ];
    }

    public function saveDefaultSchema(PhotobookContributorDesign $design): PhotobookContributorDesign
    {
        $schema = $this->generateDefaultSchema($design);

        $design->design_schema = $schema;
        $design->design_schema_generated_at = now();
        $design->design_schema_version = '1.0';
        $design->design_schema_source = 'default';
        $design->design_schema_parser_meta = ['parser' => 'PhotobookDesignSchemaService', 'generated_at' => now()->toDateTimeString()];
        $design->save();

        return $design->refresh();
    }

    private function resolvePageDimensions(PhotobookContributorDesign $design): array
    {
        $size = strtoupper((string) ($design->size ?: $design->page_size ?: '20X30'));

        if (preg_match('/(\d+)\s*[Xx]\s*(\d+)/', $size, $matches)) {
            return [((int) $matches[1]) * 100, ((int) $matches[2]) * 100];
        }

        return [2000, 3000];
    }

    private function buildFrames(int $pageNumber, int $totalPages, int $pageWidth, int $pageHeight): array
    {
        $isCover = $pageNumber === 1;
        $isLast = $pageNumber === $totalPages;

        if ($isCover || $isLast) {
            return [[
                'id' => "page_{$pageNumber}_frame_1",
                'type' => 'photo',
                'x' => (int) round($pageWidth * 0.1),
                'y' => (int) round($pageHeight * 0.1),
                'width' => (int) round($pageWidth * 0.8),
                'height' => (int) round($pageHeight * 0.75),
                'rotation' => 0,
                'border_radius' => 24,
                'placeholder' => 'Foto 1',
            ]];
        }

        $useTwoFrames = $pageNumber % 2 === 0;

        if (! $useTwoFrames) {
            return [[
                'id' => "page_{$pageNumber}_frame_1",
                'type' => 'photo',
                'x' => (int) round($pageWidth * 0.12),
                'y' => (int) round($pageHeight * 0.16),
                'width' => (int) round($pageWidth * 0.76),
                'height' => (int) round($pageHeight * 0.68),
                'rotation' => 0,
                'border_radius' => 20,
                'placeholder' => 'Foto 1',
            ]];
        }

        return [
            [
                'id' => "page_{$pageNumber}_frame_1",
                'type' => 'photo',
                'x' => (int) round($pageWidth * 0.08),
                'y' => (int) round($pageHeight * 0.16),
                'width' => (int) round($pageWidth * 0.4),
                'height' => (int) round($pageHeight * 0.68),
                'rotation' => 0,
                'border_radius' => 16,
                'placeholder' => 'Foto 1',
            ],
            [
                'id' => "page_{$pageNumber}_frame_2",
                'type' => 'photo',
                'x' => (int) round($pageWidth * 0.52),
                'y' => (int) round($pageHeight * 0.16),
                'width' => (int) round($pageWidth * 0.4),
                'height' => (int) round($pageHeight * 0.68),
                'rotation' => 0,
                'border_radius' => 16,
                'placeholder' => 'Foto 2',
            ],
        ];
    }
}
