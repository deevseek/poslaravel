<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use ZipArchive;
use DOMDocument;
use DOMXPath;
use RuntimeException;
use SimpleXMLElement;

class PhotobookDesignBuildPipelineService
{
    private const SCRIBUS_TIMEOUT_SECONDS = 120;
    private const SCRIBUS_IDLE_TIMEOUT_SECONDS = 60;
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
        $detectedPageSize = $this->detectActualPageSize($design, $pagePreviews, $idmlFile);

        $progress && $progress(60, 'Membaca struktur IDML');
        $schema = $this->idmlLayoutParserService->parseToSchema($design, null, $pagePreviews, [
            'allow_out_of_bounds' => $force,
            'target_page_width' => $detectedPageSize['width'],
            'target_page_height' => $detectedPageSize['height'],
        ]);
        $progress && $progress(75, 'Membaca spread, frame, dan text dari IDML');
        $schemaPages = $schema['pages'] ?? [];
        if (count($schemaPages) < 1) {
            throw new RuntimeException('Schema desain tidak memiliki halaman.');
        }
        $coordinateNormalization = $this->normalizeSchemaCoordinates(
            $schema,
            $detectedPageSize['width'],
            $detectedPageSize['height']
        );
        $schemaPages = $schema['pages'] ?? [];

        $photoFrameCount = collect($schemaPages)->sum(fn (array $page) => count($page['frames'] ?? []));
        if ($photoFrameCount < 1) {
            Log::warning('Parser IDML tidak menemukan frame foto; lanjut sebagai background-only template.', [
                'design_id' => $design->id ?? null,
            ]);
        }

        $editorBackgroundMeta = $this->generateCleanEditorBackgrounds($design, $schemaPages);
        $editorPages = $editorBackgroundMeta['pages'] ?? [];
        Log::info('Photobook IDML build summary.', [
            'design_id' => $design->id,
            'pages_count' => count($schemaPages),
            'text_layers_count' => collect($schemaPages)->sum(fn (array $page) => count($page['texts'] ?? [])),
            'photo_frames_count' => collect($schemaPages)->sum(fn (array $page) => count($page['frames'] ?? [])),
            'image_assets_count' => (int) ($schema['meta']['graphic_containers_scanned']['objects_with_image'] ?? 0),
            'shape_vector_count' => (int) (
                ($schema['meta']['graphic_containers_scanned']['Rectangle'] ?? 0)
                + ($schema['meta']['graphic_containers_scanned']['Polygon'] ?? 0)
                + ($schema['meta']['graphic_containers_scanned']['Oval'] ?? 0)
            ),
            'background_generation_status' => $editorBackgroundMeta['status'] ?? 'failed',
            'background_renderer' => $editorBackgroundMeta['renderer'] ?? null,
            'background_paths_count' => count($editorPages),
        ]);

        $schemaPagesByNumber = collect($schemaPages)
            ->filter(fn ($page) => is_array($page))
            ->keyBy(fn (array $page) => (int) ($page['page_number'] ?? 0));

        $totalPageCount = max(count($pagePreviews), count($schemaPages));
        $mergedPages = [];

        for ($pageNumber = 1; $pageNumber <= $totalPageCount; $pageNumber++) {
            $schemaPage = $schemaPagesByNumber->get($pageNumber, []);
            $previewPath = $pagePreviews[$pageNumber] ?? null;
            $schemaPage = $this->attachPdfCropPreviewsToPhotoFrames(
                $design,
                $schemaPage,
                $pageNumber,
                $previewPath,
                $detectedPageSize['width'],
                $detectedPageSize['height']
            );
            Log::warning('PHOTOBOOK PDF CROP DEBUG after attach', [
                'page' => $pageNumber,
                'frames' => array_map(fn ($f) => [
                    'id' => $f['id'] ?? null,
                    'preview_url' => $f['preview_url'] ?? null,
                    'preview_from_pdf_crop' => data_get($f, 'meta.preview_from_pdf_crop'),
                ], $schemaPage['frames'] ?? []),
            ]);
            $previewUrl = $previewPath ? asset('storage/'.ltrim((string) $previewPath, '/')) : null;
            $editorPath = $editorPages[$pageNumber] ?? null;
            $editorUrl = $editorPath ? asset('storage/'.ltrim((string) $editorPath, '/')) : null;
            $fallbackUsed = false;
            $cleanBackgroundReady = in_array(($editorBackgroundMeta['renderer'] ?? null), ['idml_object_renderer', 'libreoffice', 'scribus_xvfb', 'preview_copy_fallback'], true)
                && (($editorBackgroundMeta['status'] ?? 'failed') !== 'failed');
            $cleanBackgroundRenderer = $editorBackgroundMeta['renderer'] ?? 'preview_copy_fallback';
            if ($editorPath) {
                $shouldValidateWhiteCanvas = in_array(($editorBackgroundMeta['renderer'] ?? null), ['libreoffice', 'scribus_xvfb'], true);
                if ($shouldValidateWhiteCanvas) {
                    $isWhite = $this->isEditorBackgroundLikelyWhite($editorPath);
                    if ($isWhite === true) {
                        $fallbackUsed = true;
                        $editorPath = $previewPath;
                        $editorUrl = $previewUrl;
                        $cleanBackgroundReady = false;
                        $cleanBackgroundRenderer = 'preview_copy_fallback';
                    }
                }
            }
            if (empty($editorUrl) && ! empty($previewUrl)) {
                $fallbackUsed = true;
                $editorPath = $previewPath;
                $editorUrl = $previewUrl;
                $cleanBackgroundReady = false;
                $cleanBackgroundRenderer = 'preview_copy_fallback';
            }

            $layers = $this->normalizePageLayers($schemaPage, $design->id ?? null, $pageNumber);
            Log::warning('PHOTOBOOK PDF CROP DEBUG layers after normalize', [
                'page' => $pageNumber,
                'photo_layers' => array_map(fn ($l) => [
                    'id' => $l['id'] ?? null,
                    'preview_url' => $l['preview_url'] ?? null,
                    'preview_from_pdf_crop' => data_get($l, 'meta.preview_from_pdf_crop'),
                ], array_values(array_filter($layers, fn ($l) => ($l['type'] ?? null) === 'photo'))),
            ]);
            $textLayersCount = count(array_filter($layers, fn (array $layer) => ($layer['type'] ?? null) === 'text'));
            $photoLayersCount = count(array_filter($layers, fn (array $layer) => in_array(($layer['type'] ?? null), ['photo', 'image_placeholder'], true)));

            $mergedPages[] = array_merge($schemaPage, [
                'page_number' => $pageNumber,
                'page_width' => $detectedPageSize['width'],
                'page_height' => $detectedPageSize['height'],
                'page_orientation' => $detectedPageSize['orientation'],
                'orientation' => $detectedPageSize['orientation'],
                'unit' => $detectedPageSize['unit'],
                'width' => $detectedPageSize['width'],
                'height' => $detectedPageSize['height'],
                'page_size_source' => $detectedPageSize['source'],
                'background_url' => $previewUrl ?? ($schemaPage['background_url'] ?? null),
                'preview_url' => $previewUrl ?? ($schemaPage['preview_url'] ?? null),
                'editor_background_url' => $editorUrl,
                'clean_background_url' => $editorUrl,
                'visual_background_url' => $previewUrl ?? ($schemaPage['background_url'] ?? null),
                'original_preview_url' => $previewUrl ?? ($schemaPage['background_url'] ?? null),
                'clean_background_ready' => $cleanBackgroundReady,
                'clean_background_renderer' => $cleanBackgroundRenderer,
                'background_missing' => empty($previewUrl),
                'frames' => $schemaPage['frames'] ?? [],
                'texts' => $schemaPage['texts'] ?? [],
                'layers' => $layers,
                'meta' => array_merge((array) ($schemaPage['meta'] ?? []), [
                    'visual_background_available' => ! empty($previewUrl),
                ]),
            ]);

            if ($editorPath) {
                $this->logBackgroundHealth($design, $pageNumber, $editorPath);
            }

            $editorRelativePath = is_string($editorPath) && str_contains($editorPath, 'photobook/') ? $editorPath : null;
            $editorAbsolutePath = $editorRelativePath ? Storage::disk('public')->path($editorRelativePath) : null;
            $editorFileSize = ($editorAbsolutePath && is_file($editorAbsolutePath)) ? ((int) (filesize($editorAbsolutePath) ?: 0)) : 0;
            Log::info('Photobook page build result.', [
                'design_id' => $design->id,
                'page_index' => $pageNumber,
                'preview_url' => $previewUrl,
                'editor_background_url' => $editorUrl,
                'layers_count' => count($layers),
                'text_layers_count' => $textLayersCount,
                'photo_layers_count' => $photoLayersCount,
                'editor_background_path' => $editorRelativePath,
                'editor_background_size_bytes' => $editorFileSize,
                'fallback_to_preview_used' => $fallbackUsed,
            ]);
        }

        $progress && $progress(85, 'Menggabungkan background PDF dengan layout IDML');
        $schema['pages'] = $mergedPages;
        $schema['version'] = '1.0';
        $schema['source'] = 'idml_package';
        $schema['page_width'] = $detectedPageSize['width'];
        $schema['page_height'] = $detectedPageSize['height'];
        $schema['page_orientation'] = $detectedPageSize['orientation'];
        $schema['orientation'] = $detectedPageSize['orientation'];
        $schema['unit'] = $detectedPageSize['unit'];
        $schema['page_aspect_ratio'] = $detectedPageSize['aspect_ratio'];
        $schema['page_size_source'] = $detectedPageSize['source'];
        $schema['page_size_name'] = $detectedPageSize['size_name'];
        $schema['preview_width'] = data_get($detectedPageSize, 'preview_image_size.width');
        $schema['preview_height'] = data_get($detectedPageSize, 'preview_image_size.height');
        $schema['preview_unit'] = $detectedPageSize['preview_unit'] ?? 'px';
        $schema['render_width'] = data_get($detectedPageSize, 'preview_image_size.width');
        $schema['render_height'] = data_get($detectedPageSize, 'preview_image_size.height');
        if (($schema['preview_width'] ?? 0) > 0 && ($schema['preview_height'] ?? 0) > 0) {
            $schema['render_scale'] = [
                'x' => $schema['preview_width'] / max(1e-9, (float) $detectedPageSize['width']),
                'y' => $schema['preview_height'] / max(1e-9, (float) $detectedPageSize['height']),
            ];
        }
        $schema['coordinate_source_width'] = $coordinateNormalization['source_width'];
        $schema['coordinate_source_height'] = $coordinateNormalization['source_height'];
        $schema['coordinate_scale_x'] = $coordinateNormalization['scale_x'];
        $schema['coordinate_scale_y'] = $coordinateNormalization['scale_y'];
        $schema['coordinates_normalized'] = $coordinateNormalization['normalized'];
        $schema['font_styles_normalized'] = $coordinateNormalization['font_styles_normalized'];
        $schema['clean_background_ready'] = in_array(($editorBackgroundMeta['renderer'] ?? null), ['idml_object_renderer', 'libreoffice', 'scribus_xvfb', 'preview_copy_fallback'], true)
            && (($editorBackgroundMeta['status'] ?? 'failed') !== 'failed');
        $schema['clean_background_renderer'] = $editorBackgroundMeta['renderer'] ?? 'preview_copy_fallback';
        $schema['meta'] = array_merge($schema['meta'] ?? [], [
            'photo_frames_detected' => $photoFrameCount,
            'text_frames_detected' => collect($schema['pages'] ?? [])->sum(fn (array $page) => count($page['texts'] ?? [])),
            'clean_background_status' => $editorBackgroundMeta['status'] ?? 'failed',
            'clean_background_pages_count' => count($editorPages),
            'clean_background_error' => $editorBackgroundMeta['error'] ?? null,
            'clean_background_renderer' => $editorBackgroundMeta['renderer'] ?? null,
            'detected_page_width' => $detectedPageSize['width'],
            'detected_page_height' => $detectedPageSize['height'],
            'detected_orientation' => $detectedPageSize['orientation'],
            'page_size_source' => $detectedPageSize['source'],
            'preview_image_size' => $detectedPageSize['preview_image_size'],
            'pdf_page_size' => $detectedPageSize['pdf_page_size'],
            'idml_page_bounds' => $detectedPageSize['idml_page_bounds'],
            'normalization_scale_x' => $schema['meta']['normalization_scale_x'] ?? null,
            'normalization_scale_y' => $schema['meta']['normalization_scale_y'] ?? null,
            'coordinate_source_width' => $coordinateNormalization['source_width'],
            'coordinate_source_height' => $coordinateNormalization['source_height'],
            'coordinate_scale_x' => $coordinateNormalization['scale_x'],
            'coordinate_scale_y' => $coordinateNormalization['scale_y'],
            'coordinates_normalized' => $coordinateNormalization['normalized'],
            'font_styles_normalized' => $coordinateNormalization['font_styles_normalized'],
            'normalized_frames_count' => $coordinateNormalization['normalized_frames'],
            'normalized_text_layers_count' => $coordinateNormalization['normalized_texts'],
        ]);
        if (! empty($editorBackgroundMeta['warning'])) {
            $schema['meta']['clean_background_warning'] = $editorBackgroundMeta['warning'];
        }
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

        $schema = $this->normalizeDesignSchemaPageMetadata($schema);
        logger()->info('PhotoBook schema page metadata normalized', [
            'page_width' => $schema['page_width'] ?? null,
            'page_height' => $schema['page_height'] ?? null,
            'orientation' => $schema['orientation'] ?? null,
            'unit' => $schema['unit'] ?? null,
            'pages_count' => count($schema['pages'] ?? []),
            'first_page_width' => $schema['pages'][0]['width'] ?? null,
            'first_page_height' => $schema['pages'][0]['height'] ?? null,
            'first_page_orientation' => $schema['pages'][0]['orientation'] ?? null,
            'first_page_unit' => $schema['pages'][0]['unit'] ?? null,
        ]);
        $schemaPagesCount = count($schema['pages'] ?? []);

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

    private function normalizeDesignSchemaPageMetadata(array $designSchema): array
    {
        $pageWidth = isset($designSchema['page_width'])
            ? (float) $designSchema['page_width']
            : 0.0;

        $pageHeight = isset($designSchema['page_height'])
            ? (float) $designSchema['page_height']
            : 0.0;

        if ($pageWidth <= 0 || $pageHeight <= 0) {
            return $designSchema;
        }

        $orientation = $designSchema['orientation']
            ?? ($pageWidth > $pageHeight ? 'landscape' : 'portrait');

        $unit = $designSchema['unit'] ?? 'pt';
        $pageSizeSource = $designSchema['page_size_source'] ?? 'idml_document_preferences';

        $designSchema['page_width'] = $pageWidth;
        $designSchema['page_height'] = $pageHeight;
        $designSchema['orientation'] = $orientation;
        $designSchema['unit'] = $unit;
        $designSchema['page_size_source'] = $pageSizeSource;

        if (! isset($designSchema['pages']) || ! is_array($designSchema['pages'])) {
            return $designSchema;
        }

        foreach ($designSchema['pages'] as $index => $page) {
            if (! is_array($page)) {
                continue;
            }

            $page['width'] = $pageWidth;
            $page['height'] = $pageHeight;
            $page['orientation'] = $orientation;
            $page['unit'] = $unit;
            $page['page_size_source'] = $pageSizeSource;

            if (empty($page['page_number'])) {
                $page['page_number'] = $index + 1;
            }

            $designSchema['pages'][$index] = $page;
        }

        return $designSchema;
    }
    private function detectActualPageSize(PhotobookContributorDesign $design, array $pagePreviews, string $idmlRelative): array
    {
        $documentPageSize = $this->detectDocumentPageSize($idmlRelative);

        $previewPath = $pagePreviews[1] ?? null;
        $previewSize = null;
        if ($previewPath && Storage::disk('public')->exists($previewPath)) {
            $previewSize = @getimagesize(Storage::disk('public')->path($previewPath)) ?: null;
        }

        $previewWidth = (int) ($previewSize[0] ?? 0);
        $previewHeight = (int) ($previewSize[1] ?? 0);

        Log::info('Detected layout page size', [
            'width' => $documentPageSize['width'],
            'height' => $documentPageSize['height'],
            'orientation' => $documentPageSize['orientation'],
            'unit' => $documentPageSize['unit'],
            'source' => $documentPageSize['source'],
        ]);
        if ($previewWidth > 0 && $previewHeight > 0) {
            Log::info('Detected preview/render size', [
                'width' => $previewWidth,
                'height' => $previewHeight,
                'unit' => 'px',
                'source' => 'rendered_preview_image',
            ]);
        }

        $ratio = $documentPageSize['height'] > 0 ? $documentPageSize['width'] / $documentPageSize['height'] : 1.0;

        return [
            'width' => $documentPageSize['width'],
            'height' => $documentPageSize['height'],
            'orientation' => $documentPageSize['orientation'],
            'unit' => $documentPageSize['unit'],
            'aspect_ratio' => round($ratio, 6),
            'source' => $documentPageSize['source'],
            'size_name' => $documentPageSize['orientation'] === 'square' ? 'square' : 'custom',
            'preview_image_size' => $previewSize ? ['width' => $previewWidth, 'height' => $previewHeight] : null,
            'preview_unit' => 'px',
            'pdf_page_size' => null,
            'idml_page_bounds' => null,
        ];
    }

    private function detectDocumentPageSize(string $idmlRelative): array
    {
        $idmlPath = Storage::disk('public')->path($idmlRelative);
        if (! is_file($idmlPath)) {
            return [
                'width' => 595.275590551,
                'height' => 841.889763778,
                'orientation' => 'portrait',
                'unit' => 'pt',
                'source' => 'fallback_a4_point',
            ];
        }

        $zip = new ZipArchive();
        if ($zip->open($idmlPath) !== true) {
            return [
                'width' => 595.275590551,
                'height' => 841.889763778,
                'orientation' => 'portrait',
                'unit' => 'pt',
                'source' => 'fallback_a4_point',
            ];
        }

        $preferencesXml = $zip->getFromName('Resources/Preferences.xml');
        $zip->close();

        if (is_string($preferencesXml) && $preferencesXml !== '') {
            $xml = @simplexml_load_string($preferencesXml);
            if ($xml instanceof SimpleXMLElement) {
                $nodes = $xml->xpath('//*[local-name()="DocumentPreference" or local-name()="DocumentPreferences"]');
                if (! empty($nodes)) {
                    $attrs = $nodes[0]->attributes();
                    $width = isset($attrs['PageWidth']) ? (float) $attrs['PageWidth'] : null;
                    $height = isset($attrs['PageHeight']) ? (float) $attrs['PageHeight'] : null;
                    if (($width ?? 0) > 0 && ($height ?? 0) > 0) {
                        return [
                            'width' => $width,
                            'height' => $height,
                            'orientation' => $width > $height ? 'landscape' : 'portrait',
                            'unit' => 'pt',
                            'source' => 'idml_document_preferences',
                        ];
                    }
                }
            }
        }

        return [
            'width' => 595.275590551,
            'height' => 841.889763778,
            'orientation' => 'portrait',
            'unit' => 'pt',
            'source' => 'fallback_a4_point',
        ];
    }

    private function attachPdfCropPreviewsToPhotoFrames(
        PhotobookContributorDesign $design,
        array $schemaPage,
        int $pageNumber,
        ?string $previewPath,
        int $pageWidth,
        int $pageHeight
    ): array {
        $frames = is_array($schemaPage['frames'] ?? null) ? $schemaPage['frames'] : [];
        $exists = is_string($previewPath) && $previewPath !== '' && Storage::disk('public')->exists($previewPath);
        Log::warning('PHOTOBOOK PDF CROP DEBUG start', [
            'design_id' => $design->id,
            'page' => $pageNumber,
            'preview_path' => $previewPath,
            'exists' => $exists,
            'frames_count' => count($frames),
        ]);

        if (! $exists || $pageWidth < 1 || $pageHeight < 1 || count($frames) === 0) {
            return $schemaPage;
        }

        $previewAbs = Storage::disk('public')->path($previewPath);
        $previewSize = @getimagesize($previewAbs) ?: null;
        if (! is_array($previewSize) || (int) ($previewSize[0] ?? 0) < 1 || (int) ($previewSize[1] ?? 0) < 1) {
            return $schemaPage;
        }
        $imgW = (int) $previewSize[0];
        $imgH = (int) $previewSize[1];
        $mime = strtolower((string) ($previewSize['mime'] ?? ''));
        $src = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($previewAbs),
            'image/png' => @imagecreatefrompng($previewAbs),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($previewAbs) : false,
            default => @imagecreatefromstring((string) @file_get_contents($previewAbs)),
        };
        if (! is_resource($src) && ! ($src instanceof \GdImage)) {
            return $schemaPage;
        }

        foreach ($frames as &$frame) {
            Log::warning('PHOTOBOOK PDF CROP DEBUG frame', [
                'page' => $pageNumber,
                'id' => $frame['id'] ?? null,
                'missing' => data_get($frame, 'meta.image_missing'),
                'reason' => data_get($frame, 'meta.reason'),
                'has_preview_before' => ! empty($frame['preview_url']),
            ]);

            $type = strtolower((string) ($frame['type'] ?? 'photo'));
            $meta = (array) ($frame['meta'] ?? []);
            $allImageNull = empty($frame['image_url']) && empty($frame['original_image_url']) && empty($frame['asset_url']) && empty($frame['media_url']);
            if (! in_array($type, ['photo', 'image_placeholder'], true)) {
                Log::warning('PHOTOBOOK PDF CROP DEBUG skipped', ['page' => $pageNumber, 'id' => $frame['id'] ?? null, 'reason' => 'not_photo_type']);
                continue;
            }
            if (! $allImageNull || ! empty($frame['preview_url']) || ! ($meta['image_missing'] ?? false)) {
                Log::warning('PHOTOBOOK PDF CROP DEBUG skipped', ['page' => $pageNumber, 'id' => $frame['id'] ?? null, 'reason' => 'frame_not_missing_or_already_has_preview']);
                continue;
            }

            $x = (float) ($frame['x'] ?? 0);
            $y = (float) ($frame['y'] ?? 0);
            $w = (float) ($frame['width'] ?? 0);
            $h = (float) ($frame['height'] ?? 0);
            $rawX = ($x / $pageWidth) * $imgW;
            $rawY = ($y / $pageHeight) * $imgH;
            $rawW = ($w / $pageWidth) * $imgW;
            $rawH = ($h / $pageHeight) * $imgH;

            $cropX = (int) floor($rawX);
            $cropY = (int) floor($rawY);
            $cropW = max(2, (int) round($rawW));
            $cropH = max(2, (int) round($rawH));
            $clamped = false;

            if ($cropX < 0) { $cropW += $cropX; $cropX = 0; $clamped = true; }
            if ($cropY < 0) { $cropH += $cropY; $cropY = 0; $clamped = true; }
            if ($cropX + $cropW > $imgW) { $cropW = $imgW - $cropX; $clamped = true; }
            if ($cropY + $cropH > $imgH) { $cropH = $imgH - $cropY; $clamped = true; }
            $cropW = max(2, min($cropW, $imgW - $cropX));
            $cropH = max(2, min($cropH, $imgH - $cropY));
            if ($cropW < 2 || $cropH < 2) {
                Log::warning('PHOTOBOOK PDF CROP DEBUG skipped', ['page' => $pageNumber, 'id' => $frame['id'] ?? null, 'reason' => 'invalid_crop_rect']);
                continue;
            }

            $crop = @imagecrop($src, ['x' => $cropX, 'y' => $cropY, 'width' => $cropW, 'height' => $cropH]);
            if ($crop === false) {
                Log::warning('PHOTOBOOK PDF CROP DEBUG skipped', ['page' => $pageNumber, 'id' => $frame['id'] ?? null, 'reason' => 'imagecrop_failed']);
                continue;
            }

            $safeFrameId = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($frame['id'] ?? uniqid('frame_', true)));
            $cropRelativePath = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/frame-previews/page-{$pageNumber}/{$safeFrameId}.jpg";
            $cropAbsolutePath = Storage::disk('public')->path($cropRelativePath);
            if (! is_dir(dirname($cropAbsolutePath))) {
                @mkdir(dirname($cropAbsolutePath), 0775, true);
            }
            imagejpeg($crop, $cropAbsolutePath, 90);
            imagedestroy($crop);

            $frame['preview_url'] = asset('storage/'.$cropRelativePath);
            $frame['meta'] = array_merge($meta, [
                'preview_from_pdf_crop' => true,
                'preview_crop_source' => 'pdf_page_preview',
                'preview_crop_reason' => $meta['reason'] ?? null,
                'preview_crop_path' => $cropRelativePath,
                'preview_crop_clamped' => $clamped,
                'preview_crop_rect' => [
                    'x' => $cropX,
                    'y' => $cropY,
                    'width' => $cropW,
                    'height' => $cropH,
                ],
            ]);

            Log::warning('PHOTOBOOK PDF CROP DEBUG created', [
                'page' => $pageNumber,
                'id' => $frame['id'] ?? null,
                'crop_path' => $cropRelativePath,
                'url' => $frame['preview_url'],
            ]);
        }
        unset($frame);
        imagedestroy($src);
        $schemaPage['frames'] = $frames;

        return $schemaPage;
    }

    private function extractPageBoundsFromIdml(string $idmlRelative): ?array
    {
        $idmlPath = Storage::disk('public')->path($idmlRelative);
        if (!is_file($idmlPath)) return null;
        $zip = new ZipArchive();
        if ($zip->open($idmlPath) !== true) return null;
        $tmpDir = storage_path('app/tmp/photobook/idml-size-'.uniqid('', true));
        @mkdir($tmpDir, 0775, true);
        $zip->extractTo($tmpDir);
        $zip->close();
        $files = glob($tmpDir.'/Spreads/*.xml') ?: [];
        $width = null; $height = null; $bounds = null;
        foreach ($files as $file) {
            $dom = new DOMDocument();
            $dom->load($file);
            $xp = new DOMXPath($dom);
            foreach (($xp->query('//*[local-name()="Spread"]/*[local-name()="Page"]') ?: []) as $pageNode) {
                if (!$pageNode instanceof \DOMElement) continue;
                $gb = preg_split('/\s+/', trim((string) $pageNode->getAttribute('GeometricBounds')));
                if (count($gb) !== 4) continue;
                $h = abs(((float) $gb[2]) - ((float) $gb[0]));
                $w = abs(((float) $gb[3]) - ((float) $gb[1]));
                if ($w <= 0 || $h <= 0) continue;
                $width = $w; $height = $h; $bounds = ['geometric_bounds' => array_map('floatval', $gb), 'spread_file' => basename($file), 'page_name' => $pageNode->getAttribute('Name')];
                break 2;
            }
        }
        if (is_dir($tmpDir)) { exec('rm -rf '.escapeshellarg($tmpDir)); }
        if ($width === null || $height === null) return null;
        $targetW = 1241; $targetH = 1754;
        return ['raw_width' => $width, 'raw_height' => $height, 'scaled_width' => $targetW, 'scaled_height' => $targetH, 'scale_x' => $targetW / $width, 'scale_y' => $targetH / $height, 'source' => $bounds];
    }

    private function normalizeSchemaCoordinates(array &$schema, float $finalWidth, float $finalHeight): array
    {
        $sourceWidth = max(1.0, (float) ($schema['page_width'] ?? 2000));
        $sourceHeight = max(1.0, (float) ($schema['page_height'] ?? 2000));
        $scaleX = $finalWidth / $sourceWidth;
        $scaleY = $finalHeight / $sourceHeight;
        $normalized = abs($scaleX - 1.0) > 0.000001 || abs($scaleY - 1.0) > 0.000001;
        $normalizedFrames = 0;
        $normalizedTexts = 0;

        $schema['pages'] = array_map(function (array $page) use ($scaleX, $scaleY, &$normalizedFrames, &$normalizedTexts) {
            if (! empty($page['frames']) && is_array($page['frames'])) {
                $page['frames'] = array_map(function (array $frame) use ($scaleX, $scaleY, &$normalizedFrames) {
                    $normalizedFrames++;
                    return $this->scaleLayoutRect($frame, $scaleX, $scaleY);
                }, $page['frames']);
            }
            if (! empty($page['texts']) && is_array($page['texts'])) {
                $page['texts'] = array_map(function (array $text) use ($scaleX, $scaleY, &$normalizedTexts) {
                    $normalizedTexts++;
                    $text = $this->scaleLayoutRect($text, $scaleX, $scaleY);
                    if (isset($text['style']) && is_array($text['style'])) {
                        if (isset($text['style']['font_size']) && is_numeric($text['style']['font_size'])) {
                            $text['style']['font_size'] = round(((float) $text['style']['font_size']) * $scaleY, 4);
                        }
                        if (isset($text['style']['line_height']) && is_numeric($text['style']['line_height'])) {
                            $lineHeight = (float) $text['style']['line_height'];
                            if ($lineHeight > 10) {
                                $text['style']['line_height'] = round($lineHeight * $scaleY, 4);
                            }
                        }
                    }
                    return $text;
                }, $page['texts']);
            }
            if (! empty($page['layers']) && is_array($page['layers'])) {
                $page['layers'] = array_map(function (array $layer) use ($scaleX, $scaleY) {
                    $layer = $this->scaleLayoutRect($layer, $scaleX, $scaleY);
                    if (($layer['type'] ?? null) === 'text') {
                        if (isset($layer['fontSize']) && is_numeric($layer['fontSize'])) {
                            $layer['fontSize'] = round(((float) $layer['fontSize']) * $scaleY, 4);
                        }
                        if (isset($layer['lineHeight']) && is_numeric($layer['lineHeight']) && (float) $layer['lineHeight'] > 10) {
                            $layer['lineHeight'] = round(((float) $layer['lineHeight']) * $scaleY, 4);
                        }
                    }
                    return $layer;
                }, $page['layers']);
            }

            return $page;
        }, $schema['pages'] ?? []);

        Log::info('Coordinate normalization', [
            'source_width' => $sourceWidth,
            'source_height' => $sourceHeight,
            'final_width' => $finalWidth,
            'final_height' => $finalHeight,
            'scale_x' => round($scaleX, 6),
            'scale_y' => round($scaleY, 6),
            'normalized_frames' => $normalizedFrames,
            'normalized_text_layers' => $normalizedTexts,
            'coordinates_normalized' => $normalized,
        ]);
        Log::info('Font style normalization', [
            'fontSize_scaled' => 'yes',
            'absolute_lineHeight_scaled' => 'yes',
            'tracking_letterSpacing_kept' => 'yes',
            'scale_y' => round($scaleY, 6),
        ]);

        return [
            'source_width' => $sourceWidth,
            'source_height' => $sourceHeight,
            'scale_x' => round($scaleX, 6),
            'scale_y' => round($scaleY, 6),
            'normalized' => $normalized,
            'normalized_frames' => $normalizedFrames,
            'normalized_texts' => $normalizedTexts,
            'font_styles_normalized' => $normalized,
        ];
    }

    private function scaleLayoutRect(array $shape, float $scaleX, float $scaleY): array
    {
        foreach (['x', 'width'] as $key) {
            if (isset($shape[$key]) && is_numeric($shape[$key])) {
                $shape[$key] = (int) round(((float) $shape[$key]) * $scaleX);
            }
        }
        foreach (['y', 'height'] as $key) {
            if (isset($shape[$key]) && is_numeric($shape[$key])) {
                $shape[$key] = (int) round(((float) $shape[$key]) * $scaleY);
            }
        }

        return $shape;
    }

    private function generateCleanEditorBackgrounds(PhotobookContributorDesign $design, array $schemaPages, bool $keepTemp = false, bool $debug = false): array
    {
        $idmlRelative = $design->package_idml_file ?: $design->idml_file;
        $idmlPath = $idmlRelative ? Storage::disk('public')->path($idmlRelative) : null;
        if (! $idmlPath || ! is_file($idmlPath)) {
            return ['status' => 'failed', 'error' => 'File IDML tidak tersedia untuk editor background.'];
        }

        $textObjectIds = collect($schemaPages)->flatMap(fn (array $p) => $p['texts'] ?? [])->pluck('source_object_id')->filter()->unique()->values()->all();
        $textStoryIds = collect($schemaPages)->flatMap(fn (array $p) => $p['texts'] ?? [])->pluck('source_story')->filter()->unique()->values()->all();
        if (empty($textObjectIds) && empty($textStoryIds)) {
            return $this->generateIdmlObjectEditorBackgrounds($design, $schemaPages, 'Text editable tidak ditemukan; merender background dari object IDML.');
        }

        $tmpBase = storage_path('app/tmp/photobook/idml-clean');
        if (! is_dir($tmpBase)) mkdir($tmpBase, 0775, true);
        $tmpDir = $tmpBase.'/design-'.$design->id.'-'.uniqid('', true);
        $extractDir = $tmpDir.'/extract';
        $cleanDir = $tmpDir.'/clean';
        $cleanIdml = $tmpDir.'/clean.idml';
        mkdir($tmpDir, 0775, true);
        mkdir($extractDir, 0775, true);
        mkdir($cleanDir, 0775, true);

        try {
            $zip = new ZipArchive();
            if ($zip->open($idmlPath) !== true) throw new RuntimeException('IDML asli tidak valid/corrupt.');
            $zip->extractTo($extractDir);
            $zip->close();

            $this->copyDirectory($extractDir, $cleanDir);

            $removedTextFramesCount = 0;
            foreach (glob($cleanDir.'/Spreads/*.xml') ?: [] as $spreadFile) {
                $dom = new DOMDocument();
                $dom->load($spreadFile);
                $xpath = new DOMXPath($dom);
                $nodes = $xpath->query('//*[local-name()="TextFrame"]');
                $toDelete = [];
                foreach ($nodes ?: [] as $node) {
                    if (! $node instanceof \DOMElement) continue;
                    $self = trim((string) $node->getAttribute('Self'));
                    $story = trim((string) $node->getAttribute('ParentStory'));
                    if (($self !== '' && in_array($self, $textObjectIds, true)) || ($story !== '' && in_array($story, $textStoryIds, true))) {
                        $toDelete[] = $node;
                    }
                }
                foreach ($toDelete as $node) {
                    $node->parentNode?->removeChild($node);
                }
                $removedTextFramesCount += count($toDelete);
                $dom->save($spreadFile);
            }
            Log::info('Clean IDML editor background generated.', [
                'design_id' => $design->id,
                'text_frames_removed' => $removedTextFramesCount,
                'clean_idml_path' => $cleanIdml,
            ]);

            $archive = new ZipArchive();
            if ($archive->open($cleanIdml, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat clean.idml.');
            }
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($cleanDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->isDir()) continue;
                $filePath = $file->getRealPath();
                if (! $filePath || $filePath === $cleanIdml) continue;
                $local = ltrim(str_replace($cleanDir, '', $filePath), '/');
                $archive->addFile($filePath, $local);
            }
            $archive->close();

            $editorDir = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/editor-pages";
            try {
                $convertResult = $this->convertIdmlToPdf($cleanIdml, $tmpDir, $design);
                $pdfRelative = $convertResult['pdf_path'];
                Log::info('Clean PDF generated for editor background.', [
                    'design_id' => $design->id,
                    'clean_pdf_generated' => ! empty($pdfRelative),
                    'clean_pdf_path' => $pdfRelative,
                    'clean_background_renderer' => $convertResult['renderer'] ?? null,
                ]);
                $pages = $this->pdfPreviewService->generateEditorPagePreviewsFromPdfPath($design, $pdfRelative, $editorDir);
                Log::info('Clean editor JPG pages generated.', [
                    'design_id' => $design->id,
                    'clean_jpg_pages_generated_count' => count($pages),
                ]);

                return ['status' => 'ready', 'pages' => $pages, 'renderer' => $convertResult['renderer'] ?? null, 'debug' => $debug ? ($convertResult['debug'] ?? []) : []];
            } catch (\Throwable $convertError) {
                Log::warning('Convert clean IDML ke PDF gagal. Beralih ke laravel schema fallback.', [
                    'design_id' => $design->id,
                    'error' => $convertError->getMessage(),
                ]);

                return $this->generateIdmlObjectEditorBackgrounds($design, $schemaPages, $convertError->getMessage());
            }
        } catch (\Throwable $e) {
            Log::warning('Generate clean editor background gagal.', ['design_id' => $design->id, 'error' => $e->getMessage()]);
            return $this->generateIdmlObjectEditorBackgrounds($design, $schemaPages, $e->getMessage());
        } finally {
            if (! $keepTemp) $this->deleteDirectory($tmpDir);
        }
    }

    public function debugCleanEditorBackground(PhotobookContributorDesign $design, bool $keepTemp = false): array
    {
        $schema = $this->idmlLayoutParserService->parseToSchema($design, null, [], ['allow_out_of_bounds' => true]);
        $schemaPages = $schema['pages'] ?? [];
        return $this->generateCleanEditorBackgrounds($design, $schemaPages, $keepTemp, true);
    }

    private function convertIdmlToPdf(string $cleanIdmlPath, string $tmpDir, PhotobookContributorDesign $design): array
    {
        $outDir = $tmpDir.'/pdf';
        if (! is_dir($outDir)) mkdir($outDir, 0775, true);
        $libreOfficeUnsupportedIdml = false;
        $resolvedBinary = $this->resolveLibreOfficeBinary();
        if ($resolvedBinary) {
            $cmd = sprintf(
                '%s --headless --convert-to pdf --outdir %s %s',
                escapeshellarg($resolvedBinary),
                escapeshellarg($outDir),
                escapeshellarg($cleanIdmlPath)
            );
            $fullCmd = $cmd.' 2>&1';
            $lines = [];
            $code = 0;
            exec($fullCmd, $lines, $code);
            $stdout = trim(implode("\n", $lines));
            $stderr = $stdout;
            $libreOfficeUnsupportedIdml = str_contains(strtolower($stdout.' '.$stderr), 'source file could not be loaded');
            Log::info('LibreOffice clean IDML convert execution.', [
                'design_id' => $design->id,
                'resolved_libreoffice_binary' => $resolvedBinary,
                'clean_idml_path' => $cleanIdmlPath,
                'convert_command' => $cmd,
                'stdout' => $stdout,
                'stderr' => $stderr,
                'exit_code' => $code,
                'libreoffice_idml_supported' => ! $libreOfficeUnsupportedIdml,
            ]);
            if (! $libreOfficeUnsupportedIdml && $code === 0) {
                $pdf = $outDir.'/clean.pdf';
                if (! is_file($pdf)) $pdf = (glob($outDir.'/*.pdf') ?: [])[0] ?? '';
                if ($pdf && is_file($pdf)) {
                    $target = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/editor-pages/clean.pdf";
                    Storage::disk('public')->put($target, file_get_contents($pdf));
                    return ['renderer' => 'libreoffice', 'pdf_path' => $target, 'debug' => ['libreoffice_stdout' => $stdout, 'libreoffice_stderr' => $stderr, 'libreoffice_exit_code' => $code]];
                }
            }
        }

        $scribus = $this->resolveScribusBinary();
        if (! $scribus) {
            throw new RuntimeException('Scribus tidak ditemukan untuk convert clean.idml.');
        }
        $scriptPath = $tmpDir.'/scribus_export_pdf.py';
        $outputPdf = $outDir.'/clean.pdf';
        file_put_contents($scriptPath, implode("\n", [
            'import sys',
            'import scribus',
            'doc_opened = False',
            'input_idml = r"'.$cleanIdmlPath.'"',
            'output_pdf = r"'.$outputPdf.'"',
            'try:',
            '    if not scribus.openDoc(input_idml):',
            '        raise Exception("Scribus gagal membuka IDML")',
            '    doc_opened = True',
            '    pdf = scribus.PDFfile()',
            '    pdf.file = output_pdf',
            '    pdf.save()',
            '    if doc_opened:',
            '        scribus.closeDoc()',
            '    scribus.fileQuit()',
            '    sys.exit(0)',
            'except Exception as e:',
            '    print(str(e))',
            '    try:',
            '        if doc_opened:',
            '            scribus.closeDoc()',
            '    except Exception:',
            '        pass',
            '    sys.exit(1)',
        ]));
        $useXvfb = filter_var(env('PHOTOBOOK_SCRIBUS_USE_XVFB', true), FILTER_VALIDATE_BOOLEAN);
        $xvfbRun = $this->resolveXvfbRunBinary();
        if (! $useXvfb || ! $xvfbRun) throw new RuntimeException('xvfb-run wajib tersedia untuk server headless Scribus.');
        $renderer = 'scribus_xvfb';

        $command = [$xvfbRun, '-a', $scribus, '-g', '-ns', '-py', $scriptPath];
        $fullScribusCmd = implode(' ', array_map('escapeshellarg', $command));
        $startedAt = now();
        Log::info('Scribus clean IDML convert starting.', [
            'design_id' => $design->id,
            'command' => $fullScribusCmd,
            'clean_idml_path' => $cleanIdmlPath,
            'script_path' => $scriptPath,
            'output_pdf_path' => $outputPdf,
            'scribus_binary' => $scribus,
            'xvfb_run_binary' => $xvfbRun,
            'timeout_seconds' => self::SCRIBUS_TIMEOUT_SECONDS,
            'started_at' => $startedAt->toDateTimeString(),
        ]);
        $process = new Process($command, null, [
            'QT_QPA_PLATFORM' => (string) env('QT_QPA_PLATFORM', 'offscreen'),
            'HOME' => (string) env('PHOTOBOOK_SCRIBUS_HOME', '/tmp'),
        ]);
        $process->setTimeout(self::SCRIBUS_TIMEOUT_SECONDS);
        $process->setIdleTimeout(self::SCRIBUS_IDLE_TIMEOUT_SECONDS);
        $timedOut = false;
        try {
            $process->run();
        } catch (ProcessTimedOutException $e) {
            $timedOut = true;
            $process->stop(1, SIGKILL);
            @exec('pkill -f '.escapeshellarg('scribus -g -ns -py '.$scriptPath));
            @exec('pkill -f '.escapeshellarg($xvfbRun.' -a '.$scribus.' -g -ns -py '.$scriptPath));
            @exec('pkill -f '.escapeshellarg('Xvfb'));
        }
        $exitCode = $process->getExitCode() ?? 1;
        $output = trim($process->getOutput());
        $stderr = trim($process->getErrorOutput());
        $outputFiles = glob($outDir.'/*') ?: [];
        $duration = $startedAt->diffInSeconds(now());
        Log::info('Scribus clean IDML convert execution.', [
            'design_id' => $design->id,
            'scribus_binary' => $scribus,
            'xvfb_run_binary' => $xvfbRun,
            'use_xvfb' => true,
            'clean_idml_path' => $cleanIdmlPath,
            'script_path' => $scriptPath,
            'command' => $fullScribusCmd,
            'duration_seconds' => $duration,
            'stdout' => $output,
            'stderr' => $stderr,
            'exit_code' => $exitCode,
            'output_pdf_path' => $outputPdf,
            'output_files' => $outputFiles,
            'expected_pdf_exists' => is_file($outputPdf) ? 'yes' : 'no',
            'timeout' => $timedOut ? 'yes' : 'no',
        ]);
        if ($timedOut) {
            throw new RuntimeException('Scribus timeout saat import/export clean.idml');
        }
        if ($exitCode !== 0 || ! is_file($outputPdf)) {
            throw new RuntimeException('Scribus convert failed. exit_code='.$exitCode.', stderr='.$stderr.', stdout='.$output.', command='.$fullScribusCmd);
        }
        $target = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/editor-pages/clean.pdf";
        Storage::disk('public')->put($target, file_get_contents($outputPdf));
        return ['renderer' => $renderer, 'pdf_path' => $target, 'debug' => ['scribus_stdout' => $output, 'scribus_stderr' => $stderr, 'scribus_exit_code' => $exitCode]];
    }



    private function generatePreviewBasedEditorBackgrounds(PhotobookContributorDesign $design, array $schemaPages, ?string $previousError = null): array
    {
        try {
            $editorDir = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/editor-pages";
            Storage::disk('public')->makeDirectory($editorDir);

            $pages = [];
            foreach ($schemaPages as $index => $page) {
                $pageNumber = (int) ($page['page_number'] ?? ($index + 1));
                $previewPath = $this->resolvePreviewPathForPage($design, $pageNumber, $page);
                if (! $previewPath) {
                    continue;
                }
                $filename = sprintf('page-%d.jpg', $pageNumber);
                $absolutePath = Storage::disk('public')->path($editorDir.'/'.$filename);
                Storage::disk('public')->put($editorDir.'/'.$filename, file_get_contents($previewPath));
                $this->logBackgroundHealth($design, $pageNumber, $editorDir.'/'.$filename);

                $pages[$pageNumber] = $editorDir.'/'.$filename;
            }

            return [
                'status' => 'ready',
                'pages' => $pages,
                'renderer' => 'preview_copy_fallback',
                'error' => null,
                'warning' => 'Generated from preview copy fallback to preserve original template visuals',
                'previous_error' => $previousError,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'failed',
                'error' => 'Fallback renderer gagal: '.$e->getMessage(),
                'renderer' => 'preview_copy_fallback',
            ];
        }
    }

    private function generateIdmlObjectEditorBackgrounds(PhotobookContributorDesign $design, array $schemaPages, ?string $previousError = null): array
    {
        try {
            $editorDir = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/editor-pages";
            Storage::disk('public')->makeDirectory($editorDir);

            $pages = [];
            $unsupported = [];
            $totalRenderedObjects = 0;
            $totalVisibleCandidates = 0;
            foreach ($schemaPages as $index => $page) {
                $pageNumber = (int) ($page['page_number'] ?? ($index + 1));
                $width = max(1, (int) ($page['page_width'] ?? $page['width'] ?? 1241));
                $height = max(1, (int) ($page['page_height'] ?? $page['height'] ?? 1754));

                $im = imagecreatetruecolor($width, $height);
                $white = imagecolorallocate($im, 255, 255, 255);
                imagefilledrectangle($im, 0, 0, $width, $height, $white);

                $rendered = 0;
                $skipped = 0;
                $shapesCount = 0;
                $pathsCount = 0;
                $imagesCount = 0;
                foreach (($page['layers'] ?? []) as $layer) {
                    if (!is_array($layer)) continue;
                    $type = strtolower((string) ($layer['type'] ?? ''));
                    $editable = (bool) ($layer['editable'] ?? false);
                    if ($editable || $type === 'text') {
                        $skipped++;
                        continue;
                    }
                    if (in_array($type, ['photo', 'image', 'image_placeholder'], true)) {
                        $imagesCount++;
                        $skipped++;
                        continue;
                    }
                    if (in_array($type, ['shape', 'rectangle', 'polygon', 'oval'], true)) {
                        $shapesCount++;
                    } elseif (in_array($type, ['path', 'line'], true)) {
                        $pathsCount++;
                    } else {
                        $unsupported[] = $layer['id'] ?? ('page_'.$pageNumber.'_unknown');
                        $skipped++;
                        continue;
                    }
                    $x = (int) round((float) ($layer['x'] ?? 0));
                    $y = (int) round((float) ($layer['y'] ?? 0));
                    $w = max(1, (int) round((float) ($layer['width'] ?? 0)));
                    $h = max(1, (int) round((float) ($layer['height'] ?? 0)));
                    $meta = (array) ($layer['meta'] ?? []);
                    $style = strtolower((string) (($meta['applied_object_style'] ?? '') . ' ' . ($meta['applied_graphic_object_style'] ?? '') . ' ' . ($meta['label'] ?? '') . ' ' . ($meta['name'] ?? '') . ' ' . ($meta['script_label'] ?? '')));
                    [$r,$g,$b] = $this->resolveIdmlStyleColor($style, $meta, $layer['id'] ?? null);
                    $totalVisibleCandidates++;
                    $fill = imagecolorallocate($im, $r, $g, $b);
                    imagefilledrectangle($im, $x, $y, $x + $w, $y + $h, $fill);
                    $strokeWidth = max(0, (int) round((float) ($meta['stroke_weight'] ?? $meta['StrokeWeight'] ?? 0)));
                    if ($strokeWidth > 0) {
                        [$sr, $sg, $sb] = $this->resolveIdmlStyleColor((string) ($meta['stroke_color'] ?? $meta['StrokeColor'] ?? ''), $meta, $layer['id'] ?? null, true);
                        $stroke = imagecolorallocate($im, $sr, $sg, $sb);
                        imagesetthickness($im, max(1, min(8, $strokeWidth)));
                        imagerectangle($im, $x, $y, $x + $w, $y + $h, $stroke);
                        imagesetthickness($im, 1);
                    }
                    $rendered++;
                }
                $totalRenderedObjects += $rendered;

                $filename = sprintf('page-%d.jpg', $pageNumber);
                $relative = $editorDir.'/'.$filename;
                $absolute = Storage::disk('public')->path($relative);
                imagejpeg($im, $absolute, 92);
                imagedestroy($im);
                $this->logBackgroundHealth($design, $pageNumber, $relative);
                $pages[$pageNumber] = $relative;
                Log::info('IDML object renderer page summary.', [
                    'design_id' => $design->id,
                    'page_number' => $pageNumber,
                    'canvas_width' => $width,
                    'canvas_height' => $height,
                    'shapes_count' => $shapesCount,
                    'images_count' => $imagesCount,
                    'paths_count' => $pathsCount,
                    'rendered_objects_count' => $rendered,
                    'skipped_objects_count' => $skipped,
                ]);
            }

            $status = empty($unsupported) ? 'ready' : 'partial';
            $renderer = empty($unsupported) ? 'idml_object_renderer' : 'idml_partial_renderer';
            $warning = empty($unsupported) ? null : 'Sebagian object IDML belum dirender: '.implode(', ', array_slice($unsupported,0,10));
            if ($totalVisibleCandidates > 0 && $totalRenderedObjects === 0) {
                return [
                    'status' => 'failed',
                    'pages' => $pages,
                    'renderer' => 'idml_object_renderer',
                    'error' => 'Renderer IDML tidak menggambar object visible apa pun.',
                    'warning' => 'Object terdeteksi namun output kosong.',
                    'previous_error' => $previousError,
                ];
            }

            return [
                'status' => $status,
                'pages' => $pages,
                'renderer' => $renderer,
                'error' => null,
                'warning' => $warning,
                'previous_error' => $previousError,
            ];
        } catch (\Throwable $e) {
            return $this->generatePreviewBasedEditorBackgrounds($design, $schemaPages, ($previousError ? $previousError.'; ' : '').$e->getMessage());
        }
    }

    private function resolveIdmlStyleColor(string $style, array $meta, ?string $layerId = null, bool $forStroke = false): array
    {
        $haystack = strtolower(trim($style.' '.(string) ($meta['fill_color'] ?? '').' '.(string) ($meta['FillColor'] ?? '').' '.(string) ($meta['stroke_color'] ?? '').' '.(string) ($meta['StrokeColor'] ?? '')));
        if (str_contains($haystack, 'black')) return [0, 0, 0];
        if (str_contains($haystack, 'white')) return [255, 255, 255];
        if (str_contains($haystack, 'gray') || str_contains($haystack, 'grey')) return [191, 191, 191];
        if (str_contains($haystack, 'paper')) return [255, 255, 255];
        if (str_contains($haystack, 'none')) return $forStroke ? [0, 0, 0] : [230, 230, 230];
        if (preg_match('/cmyk\\((\\d+),(\\d+),(\\d+),(\\d+)\\)/i', $haystack, $m) === 1) {
            $c = ((float) $m[1]) / 100; $mY = ((float) $m[2]) / 100; $y = ((float) $m[3]) / 100; $k = ((float) $m[4]) / 100;
            return [(int) round(255 * (1 - $c) * (1 - $k)), (int) round(255 * (1 - $mY) * (1 - $k)), (int) round(255 * (1 - $y) * (1 - $k))];
        }
        Log::warning('IDML style color unresolved, fallback color used.', ['layer_id' => $layerId, 'style' => $style, 'meta' => $meta]);
        return $forStroke ? [80, 80, 80] : [230, 230, 230];
    }

    private function resolvePreviewPathForPage(PhotobookContributorDesign $design, int $pageNumber, array $page): ?string
    {
        $candidates = [
            $design->page_previews[$pageNumber] ?? null,
            $page['preview_path'] ?? null,
            $page['background_path'] ?? null,
        ];
        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') continue;
            $relative = ltrim($candidate, '/');
            if (Storage::disk('public')->exists($relative)) {
                return Storage::disk('public')->path($relative);
            }
        }
        return null;
    }

    private function normalizePageLayers(array $page, ?int $designId = null, ?int $pageNumberForLog = null): array
    {
        $existingLayerCandidates = [
            $page['layers'] ?? null,
            $page['elements'] ?? null,
            $page['items'] ?? null,
            $page['objects'] ?? null,
            $page['text_frames'] ?? null,
            $page['textFrames'] ?? null,
            $page['editable_texts'] ?? null,
        ];

        $existingLayers = collect($existingLayerCandidates)
            ->filter(fn ($value) => is_array($value))
            ->flatten(1)
            ->filter(fn ($item) => is_array($item))
            ->values();

        $textLayers = collect($page['texts'] ?? [])->map(fn (array $text) => [
            'id' => $text['id'] ?? null,
            'type' => 'text',
            'page_number' => (int) ($text['page_number'] ?? $page['page_number'] ?? 1),
            'content' => $text['text'] ?? ($text['content'] ?? ''),
            'text' => $text['text'] ?? ($text['content'] ?? ''),
            'x' => (int) ($text['x'] ?? 0),
            'y' => (int) ($text['y'] ?? 0),
            'width' => (int) ($text['width'] ?? 0),
            'height' => (int) ($text['height'] ?? 0),
            'rotation' => (float) ($text['rotation'] ?? 0),
            'opacity' => (float) ($text['opacity'] ?? 1),
            'fontFamily' => $text['fontFamily'] ?? ($text['style']['font_family'] ?? null),
            'fontSize' => isset($text['fontSize']) ? (float) $text['fontSize'] : (isset($text['style']['font_size']) ? (float) $text['style']['font_size'] : null),
            'fontWeight' => $text['fontWeight'] ?? ($text['style']['font_weight'] ?? 'normal'),
            'fontStyle' => $text['fontStyle'] ?? ($text['style']['font_style'] ?? 'normal'),
            'color' => $text['color'] ?? ($text['style']['color'] ?? '#000000'),
            'textAlign' => $text['textAlign'] ?? ($text['style']['text_align'] ?? 'left'),
            'lineHeight' => isset($text['lineHeight']) ? (float) $text['lineHeight'] : (isset($text['style']['line_height']) ? (float) $text['style']['line_height'] : null),
            'letterSpacing' => isset($text['letterSpacing']) ? (float) $text['letterSpacing'] : (isset($text['style']['letter_spacing']) ? (float) $text['style']['letter_spacing'] : null),
            'source_story' => $text['source_story'] ?? null,
            'source_object_id' => $text['source_object_id'] ?? null,
            'meta' => (array) ($text['meta'] ?? []),
        ]);

        $photoLayers = collect($page['frames'] ?? [])->map(fn (array $frame) => [
            'id' => $frame['id'] ?? null,
            'type' => 'photo',
            'page_number' => (int) ($frame['page_number'] ?? $page['page_number'] ?? 1),
            'source_object_id' => $frame['source_object_id'] ?? null,
            'x' => (int) ($frame['x'] ?? 0),
            'y' => (int) ($frame['y'] ?? 0),
            'width' => (int) ($frame['width'] ?? 0),
            'height' => (int) ($frame['height'] ?? 0),
            'rotation' => (float) ($frame['rotation'] ?? 0),
            'opacity' => (float) ($frame['opacity'] ?? 1),
            'image_url' => $frame['image_url'] ?? null,
            'original_image_url' => $frame['original_image_url'] ?? null,
            'asset_url' => $frame['asset_url'] ?? null,
            'media_url' => $frame['media_url'] ?? null,
            'preview_url' => $frame['preview_url'] ?? null,
            'placeholder' => $frame['placeholder'] ?? 'Foto',
            'polygon_points' => $frame['polygon_points'] ?? null,
            'border_radius' => (float) ($frame['border_radius'] ?? 0),
            'meta' => (array) ($frame['meta'] ?? []),
        ]);
        $framesById = collect($page['frames'] ?? [])
            ->filter(fn ($f) => is_array($f))
            ->filter(fn ($f) => trim((string) ($f['id'] ?? '')) !== '')
            ->keyBy(fn ($f) => (string) ($f['id'] ?? ''));
        $framesBySourceObjectId = collect($page['frames'] ?? [])
            ->filter(fn ($f) => is_array($f))
            ->filter(fn ($f) => trim((string) ($f['source_object_id'] ?? '')) !== '')
            ->keyBy(fn ($f) => (string) ($f['source_object_id'] ?? ''));

        if ($existingLayers->isNotEmpty()) {
            $textsByStory = collect($page['texts'] ?? [])->filter(fn (array $t) => trim((string) ($t['source_story'] ?? '')) !== '')
                ->mapWithKeys(fn (array $t) => [trim((string) $t['source_story']) => (string) ($t['text'] ?? $t['content'] ?? '')]);
            $textsByObject = collect($page['texts'] ?? [])->filter(fn (array $t) => trim((string) ($t['source_object_id'] ?? '')) !== '')
                ->mapWithKeys(fn (array $t) => [trim((string) $t['source_object_id']) => (string) ($t['text'] ?? $t['content'] ?? '')]);

            $existingLayers = $existingLayers->map(function (array $layer) use ($textsByStory, $textsByObject, $framesById, $framesBySourceObjectId) {
                if (($layer['type'] ?? null) !== 'text') {
                    $layerType = strtolower((string) ($layer['type'] ?? ''));
                    if (! in_array($layerType, ['photo', 'image_placeholder'], true)) {
                        return $layer;
                    }

                    $layerId = trim((string) ($layer['id'] ?? ''));
                    $sourceObjectId = trim((string) ($layer['source_object_id'] ?? data_get($layer, 'meta.source_object_id') ?? ''));
                    $frame = ($layerId !== '' ? $framesById->get($layerId) : null)
                        ?? ($sourceObjectId !== '' ? $framesBySourceObjectId->get($sourceObjectId) : null);
                    if (! is_array($frame)) {
                        return $layer;
                    }

                    foreach (['image_url', 'original_image_url', 'asset_url', 'media_url', 'preview_url'] as $key) {
                        if (! empty($frame[$key])) {
                            $layer[$key] = $frame[$key];
                        }
                    }
                    $layer['meta'] = array_merge((array) ($layer['meta'] ?? []), (array) ($frame['meta'] ?? []));

                    return $layer;
                }

                $content = (string) ($layer['content'] ?? $layer['text'] ?? '');
                if (trim($content) !== '') {
                    $layer['content'] = $content;
                    $layer['text'] = $content;
                    return $layer;
                }

                $sourceStory = trim((string) ($layer['source_story'] ?? ''));
                $sourceObjectId = trim((string) ($layer['source_object_id'] ?? ''));
                $resolved = '';
                if ($sourceStory !== '') {
                    $resolved = (string) ($textsByStory->get($sourceStory, ''));
                }
                if ($resolved === '' && $sourceObjectId !== '') {
                    $resolved = (string) ($textsByObject->get($sourceObjectId, ''));
                }

                $layer['content'] = $resolved;
                $layer['text'] = $resolved;

                return $layer;
            });
        }

        $layersSource = $existingLayers->isNotEmpty()
            ? $existingLayers
            : $textLayers->concat($photoLayers);

        $beforeCount = $layersSource->count();
        $duplicateKeys = [];
        $seen = [];

        $deduped = $layersSource
            ->filter(function (array $layer) use (&$seen, &$duplicateKeys) {
                $key = $this->buildLayerDedupKey($layer);
                if (isset($seen[$key])) {
                    $duplicateKeys[] = $key;
                    return false;
                }
                $seen[$key] = true;
                return true;
            })
            ->values()
            ->all();

        Log::info('Photobook layer dedupe before save.', [
            'design_id' => $designId,
            'page_number' => $pageNumberForLog ?? (int) ($page['page_number'] ?? 0),
            'layers_source' => $existingLayers->isNotEmpty() ? 'existing_layers' : 'texts_plus_frames',
            'before_dedupe_layers_count' => $beforeCount,
            'after_dedupe_layers_count' => count($deduped),
            'duplicated_layers_removed' => $beforeCount - count($deduped),
            'duplicate_keys_removed' => array_values(array_unique($duplicateKeys)),
        ]);

        return $deduped;
    }

    private function hydrateMissingPhotoPreviewLayers(
        PhotobookContributorDesign $design,
        int $pageNumber,
        array $layers,
        ?string $previewPath,
        int $pageWidth,
        int $pageHeight
    ): array {
        if (! is_string($previewPath) || $previewPath === '' || ! is_file($previewPath)) {
            return $layers;
        }

        [$previewW, $previewH] = @getimagesize($previewPath) ?: [0, 0];
        if ($previewW < 1 || $previewH < 1) return $layers;
        $imageData = @file_get_contents($previewPath);
        $src = $imageData ? @imagecreatefromstring((string) $imageData) : false;
        if ($src === false) return $layers;

        foreach ($layers as &$layer) {
            if (($layer['type'] ?? null) !== 'photo') continue;
            $meta = (array) ($layer['meta'] ?? []);
            $allNull = empty($layer['image_url']) && empty($layer['original_image_url']) && empty($layer['asset_url']) && empty($layer['media_url']);
            if (! $allNull || !($meta['image_missing'] ?? false)) continue;

            $x = (float) ($layer['x'] ?? 0); $y = (float) ($layer['y'] ?? 0);
            $w = max(1.0, (float) ($layer['width'] ?? 1)); $h = max(1.0, (float) ($layer['height'] ?? 1));
            $cropX = (int) floor(($x / $pageWidth) * $previewW);
            $cropY = (int) floor(($y / $pageHeight) * $previewH);
            $cropW = (int) ceil(($w / $pageWidth) * $previewW);
            $cropH = (int) ceil(($h / $pageHeight) * $previewH);
            $clamped = false;
            if ($cropX < 0) { $cropW += $cropX; $cropX = 0; $clamped = true; }
            if ($cropY < 0) { $cropH += $cropY; $cropY = 0; $clamped = true; }
            if ($cropX + $cropW > $previewW) { $cropW = $previewW - $cropX; $clamped = true; }
            if ($cropY + $cropH > $previewH) { $cropH = $previewH - $cropY; $clamped = true; }
            if ($cropW < 1 || $cropH < 1) continue;

            $destRelative = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/frame-previews/page-{$pageNumber}/".($layer['id'] ?? uniqid('frame_', true)).'.jpg';
            $destAbsolute = Storage::disk('public')->path($destRelative);
            if (! is_dir(dirname($destAbsolute))) @mkdir(dirname($destAbsolute), 0775, true);

            $crop = imagecrop($src, ['x' => $cropX, 'y' => $cropY, 'width' => $cropW, 'height' => $cropH]);
            if ($crop === false) continue;
            imagejpeg($crop, $destAbsolute, 90);
            imagedestroy($crop);

            $layer['preview_url'] = asset('storage/'.ltrim($destRelative, '/'));
            $meta['preview_from_pdf_crop'] = true;
            $meta['preview_crop_source'] = 'pdf_page_preview';
            $meta['preview_crop_reason'] = $meta['reason'] ?? 'linked_file_not_packaged';
            $meta['preview_crop_path'] = $destRelative;
            if ($clamped) $meta['preview_crop_clamped'] = true;
            if (abs((float) ($layer['rotation'] ?? 0)) > 0.01) $meta['preview_crop_rotation_warning'] = true;
            $layer['meta'] = $meta;
        }
        unset($layer);
        imagedestroy($src);
        return $layers;
    }

    private function buildLayerDedupKey(array $layer): string
    {
        $type = (string) ($layer['type'] ?? '');
        $pageNumber = (int) ($layer['page_number'] ?? 1);

        if ($type === 'text') {
            $sourceStory = trim((string) ($layer['source_story'] ?? ''));
            $sourceObjectId = trim((string) ($layer['source_object_id'] ?? ''));
            $content = trim((string) ($layer['content'] ?? $layer['text'] ?? ''));
            return implode('|', [$type, $pageNumber, $sourceStory, $sourceObjectId, (string) ($layer['x'] ?? 0), (string) ($layer['y'] ?? 0), (string) ($layer['width'] ?? 0), (string) ($layer['height'] ?? 0), $content]);
        }

        if (in_array($type, ['photo', 'image_placeholder'], true)) {
            $id = trim((string) ($layer['id'] ?? ''));
            $sourceObjectId = trim((string) ($layer['source_object_id'] ?? ''));
            if ($id !== '' || $sourceObjectId !== '') {
                return implode('|', [$type, $pageNumber, $id, $sourceObjectId]);
            }
            $content = trim((string) ($layer['content'] ?? $layer['placeholder'] ?? ''));
            return implode('|', [$type, $pageNumber, (string) ($layer['x'] ?? 0), (string) ($layer['y'] ?? 0), (string) ($layer['width'] ?? 0), (string) ($layer['height'] ?? 0), $content]);
        }

        return implode('|', [$type, $pageNumber, trim((string) ($layer['id'] ?? '')), trim((string) ($layer['source_object_id'] ?? ''))]);
    }

    private function isEditorBackgroundLikelyWhite(string $relativePath): ?bool
    {
        if (! Storage::disk('public')->exists($relativePath)) {
            return null;
        }

        return $this->isLikelyWhiteImage(Storage::disk('public')->path($relativePath));
    }

    private function logBackgroundHealth(PhotobookContributorDesign $design, int $pageNumber, string $relativePath): void
    {
        $absolutePath = Storage::disk('public')->path($relativePath);
        $exists = is_file($absolutePath);
        $size = $exists ? (int) (@filesize($absolutePath) ?: 0) : 0;
        $dimensions = $exists ? (@getimagesize($absolutePath) ?: null) : null;
        $isWhite = $exists ? $this->isLikelyWhiteImage($absolutePath) : null;
        Log::info('Photobook background validation.', [
            'design_id' => $design->id,
            'page_number' => $pageNumber,
            'relative_path' => $relativePath,
            'public_url' => asset('storage/'.ltrim($relativePath, '/')),
            'exists' => $exists,
            'size_bytes' => $size,
            'width' => $dimensions[0] ?? null,
            'height' => $dimensions[1] ?? null,
            'likely_white_canvas' => $isWhite,
        ]);
    }

    private function isLikelyWhiteImage(string $path): ?bool
    {
        $img = @imagecreatefromstring((string) @file_get_contents($path));
        if ($img === false) return null;
        $w = imagesx($img);
        $h = imagesy($img);
        if ($w < 1 || $h < 1) {
            imagedestroy($img);
            return null;
        }
        $sample = 0;
        $bright = 0;
        for ($y = 0; $y < $h; $y += max(1, (int) floor($h / 30))) {
            for ($x = 0; $x < $w; $x += max(1, (int) floor($w / 30))) {
                $rgb = imagecolorat($img, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $sample++;
                if ($r >= 245 && $g >= 245 && $b >= 245) $bright++;
            }
        }
        imagedestroy($img);
        return $sample > 0 ? (($bright / $sample) >= 0.98) : null;
    }

    private function resolveLibreOfficeBinary(): ?string
    {
        $envBinary = env('LIBREOFFICE_BINARY');
        $candidates = [
            is_string($envBinary) ? trim($envBinary) : '',
            '/usr/bin/soffice',
            '/usr/bin/libreoffice',
            '/usr/local/bin/soffice',
            '/usr/local/bin/libreoffice',
            trim((string) shell_exec('command -v soffice 2>/dev/null')),
            trim((string) shell_exec('command -v libreoffice 2>/dev/null')),
            trim((string) shell_exec('which soffice 2>/dev/null')),
            trim((string) shell_exec('which libreoffice 2>/dev/null')),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === '') {
                continue;
            }

            $absolutePath = str_starts_with($candidate, '/') ? realpath($candidate) ?: $candidate : null;
            if (! $absolutePath || ! str_starts_with($absolutePath, '/')) {
                continue;
            }

            if (file_exists($absolutePath) && is_executable($absolutePath)) {
                return $absolutePath;
            }
        }

        return null;
    }

    private function resolveScribusBinary(): ?string
    {
        $envBinary = env('SCRIBUS_BINARY');
        $candidates = [
            is_string($envBinary) ? trim($envBinary) : '',
            '/usr/bin/scribus',
            '/usr/bin/scribus-ng',
            '/usr/bin/scribus-trunk',
            trim((string) shell_exec('command -v scribus 2>/dev/null')),
            trim((string) shell_exec('command -v scribus-ng 2>/dev/null')),
            trim((string) shell_exec('command -v scribus-trunk 2>/dev/null')),
        ];
        foreach ($candidates as $candidate) {
            if ($candidate === '') continue;
            $absolutePath = str_starts_with($candidate, '/') ? realpath($candidate) ?: $candidate : null;
            if (! $absolutePath || ! str_starts_with($absolutePath, '/')) continue;
            if (file_exists($absolutePath) && is_executable($absolutePath)) return $absolutePath;
        }
        return null;
    }

    private function resolveXvfbRunBinary(): ?string
    {
        $envBinary = env('XVFB_RUN_BINARY');
        $candidates = [
            is_string($envBinary) ? trim($envBinary) : '',
            '/usr/bin/xvfb-run',
            '/usr/local/bin/xvfb-run',
            trim((string) shell_exec('command -v xvfb-run 2>/dev/null')),
            trim((string) shell_exec('which xvfb-run 2>/dev/null')),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === '') continue;
            $absolutePath = str_starts_with($candidate, '/') ? realpath($candidate) ?: $candidate : null;
            if (! $absolutePath || ! str_starts_with($absolutePath, '/')) continue;
            if (file_exists($absolutePath) && is_executable($absolutePath)) return $absolutePath;
        }

        return null;
    }

    private function deleteDirectory(string $directory): void
    {
        if (! is_dir($directory)) return;
        foreach (scandir($directory) ?: [] as $item) {
            if (in_array($item, ['.', '..'], true)) continue;
            $path = $directory.'/'.$item;
            is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);
        }
        @rmdir($directory);
    }

    private function copyDirectory(string $source, string $destination): void
    {
        if (! is_dir($source)) {
            throw new RuntimeException('Folder source clean background tidak ditemukan.');
        }

        if (! is_dir($destination)) {
            mkdir($destination, 0775, true);
        }

        foreach (scandir($source) ?: [] as $item) {
            if (in_array($item, ['.', '..'], true)) continue;
            $from = $source.'/'.$item;
            $to = $destination.'/'.$item;
            if (is_dir($from)) {
                $this->copyDirectory($from, $to);
                continue;
            }
            copy($from, $to);
        }
    }
}
