<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class IdmlLayoutParserService
{
    private const POINT_TO_PX = 1.333333;

    public function parseToSchema(PhotobookContributorDesign $design, bool $debug = false, bool $allowOutOfBounds = false): array
    {
        return $this->withExtractedIdml($design, function (string $tmpDir, string $relativePath) use ($design, $debug, $allowOutOfBounds) {
            $references = $this->readDesignMapReferences($tmpDir);
            $spreadFiles = $this->resolveFiles($tmpDir, $references['spreads'] ?? [], 'Spreads/*.xml');
            $storyFiles = $this->resolveFiles($tmpDir, $references['stories'] ?? [], 'Stories/*.xml');

            $storyMap = $this->buildStoryMap($storyFiles);
            [$pageWidth, $pageHeight] = $this->resolvePageDimensions($design, $tmpDir);

            $pagesByNumber = [];
            $frameCounter = 1;
            $textCounter = 1;
            $debugSpreads = [];
            $duplicateSkipped = 0;

            foreach (array_values($spreadFiles) as $spreadFile) {
                $analysis = $this->analyzeSpread($spreadFile, $pageWidth, $pageHeight, $storyMap, $allowOutOfBounds);
                $debugSpreads[] = $analysis['debug'];

                foreach ($analysis['pages'] as $page) {
                    $pageNumber = (int) ($page['page_number'] ?? 0);
                    if ($pageNumber < 1) {
                        continue;
                    }
                    if (! isset($pagesByNumber[$pageNumber])) {
                        $pagesByNumber[$pageNumber] = ['page_number' => $pageNumber, 'frames' => [], 'texts' => []];
                    }

                    foreach ($page['frames'] as $frame) {
                        $frame['id'] = 'idml_frame_'.$frameCounter;
                        $frame['placeholder'] = 'Foto '.$frameCounter;
                        $alreadyExists = collect($pagesByNumber[$pageNumber]['frames'])->contains(fn (array $existing) => $this->isDuplicateFrame($existing, $frame));
                        if ($alreadyExists) {
                            $duplicateSkipped++;
                            Log::debug('Photobook IDML duplicate frame skipped.', ['design_id' => $design->id, 'page_number' => $pageNumber, 'frame' => $frame]);
                            continue;
                        }
                        $pagesByNumber[$pageNumber]['frames'][] = $frame;
                        $frameCounter++;
                    }

                    foreach ($page['texts'] as $text) {
                        $text['id'] = 'idml_text_'.$textCounter++;
                        $pagesByNumber[$pageNumber]['texts'][] = $text;
                    }
                }
            }

            ksort($pagesByNumber);
            $pages = [];
            foreach ($pagesByNumber as $pageNumber => $page) {
                $bg = $this->resolvePageBackgroundUrl($design, (int) $pageNumber);
                $pages[] = [
                    'page_number' => (int) $pageNumber,
                    'background_url' => $bg,
                    'preview_url' => $bg,
                    'background_missing' => empty($bg),
                    'frames' => $page['frames'],
                    'texts' => $page['texts'],
                ];
            }

            return [
                'version' => '1.0',
                'source' => 'idml_package',
                'parser' => 'IdmlZipParserService',
                'page_width' => $pageWidth,
                'page_height' => $pageHeight,
                'schema_pages_count' => count($pages),
                'pages' => $pages,
                'meta' => [
                    'idml_file' => $relativePath,
                    'pdf_file' => $design->package_pdf_file,
                    'generated_at' => now()->toDateTimeString(),
                    'designmap_found' => $references['found'] ?? false,
                    'spreads_count' => count($spreadFiles),
                    'stories_count' => count($storyFiles),
                    'photo_frames_detected' => max(0, $frameCounter - 1),
                    'text_frames_detected' => max(0, $textCounter - 1),
                    'duplicate_frames_skipped' => $duplicateSkipped,
                    'spread_debug' => $debug ? $debugSpreads : null,
                ],
            ];
        });
    }

    public function debugIdml(PhotobookContributorDesign $design): array
    {
        $schema = $this->parseToSchema($design, true, true);
        $pages = $schema['pages'] ?? [];
        $photoFrames = collect($pages)->sum(fn (array $p) => count($p['frames'] ?? []));
        $textFrames = collect($pages)->sum(fn (array $p) => count($p['texts'] ?? []));

        return [
            'idml_zip_valid' => true,
            'designmap_found' => (bool) data_get($schema, 'meta.designmap_found', false),
            'spreads_count' => (int) data_get($schema, 'meta.spreads_count', 0),
            'stories_count' => (int) data_get($schema, 'meta.stories_count', 0),
            'pages_detected' => count($pages),
            'photo_frames_detected' => $photoFrames,
            'text_frames_detected' => $textFrames,
            'duplicate_frames_skipped' => (int) data_get($schema, 'meta.duplicate_frames_skipped', 0),
            'schema' => $schema,
        ];
    }

    private function analyzeSpread(string $spreadFile, int $schemaPageWidth, int $schemaPageHeight, array $storyMap, bool $allowOutOfBounds): array
    {
        $dom = new DOMDocument();
        $dom->load($spreadFile);
        $xpath = new DOMXPath($dom);
        $pageNodes = $xpath->query('//*[local-name()="Page"]');
        $spreadPages = $this->extractSpreadPages($pageNodes, $spreadFile);

        $pages = [];
        foreach ($spreadPages as $page) {
            $pages[(int) $page['page_number']] = ['page_number' => (int) $page['page_number'], 'frames' => [], 'texts' => []];
        }

        $objectNodes = $xpath->query('//*[local-name()="Rectangle" or local-name()="Polygon" or local-name()="Oval" or local-name()="GraphicLine" or local-name()="TextFrame"]');
        foreach ($objectNodes ?: [] as $node) {
            if (! $node instanceof DOMElement) continue;
            $name = $node->localName;
            $bounds = $this->extractBoundsFromNode($node);
            if ($bounds === null) continue;
            [$normalizedBounds, $mappingConfidence, $pageNumber] = $this->normalizeObjectBoundsToPage($bounds, $spreadPages, $schemaPageWidth, $schemaPageHeight, $allowOutOfBounds);
            if ($normalizedBounds === null || empty($pageNumber) || ! isset($pages[$pageNumber])) continue;

            if ($name === 'TextFrame') {
                $storyId = (string) $node->getAttribute('ParentStory');
                $story = $storyMap[$storyId] ?? ['text' => '', 'style' => []];
                $pages[$pageNumber]['texts'][] = [
                    'type' => 'text', 'page_number' => $pageNumber,
                    'x' => (int) round($normalizedBounds['x']), 'y' => (int) round($normalizedBounds['y']),
                    'width' => (int) round($normalizedBounds['width']), 'height' => (int) round($normalizedBounds['height']),
                    'rotation' => (float) ($normalizedBounds['rotation'] ?? 0),
                    'text' => $story['text'] ?? '',
                    'editable' => true,
                    'placeholder' => 'Editable text',
                    'style' => $story['style'] ?? [],
                    'source_story' => $storyId,
                    'source_object' => 'TextFrame',
                ];
                continue;
            }

            if (! $this->isPhotoFrameNode($node, $bounds)) continue;
            $frame = [
                'type' => 'photo', 'page_number' => $pageNumber,
                'x' => (int) round($normalizedBounds['x']), 'y' => (int) round($normalizedBounds['y']),
                'width' => (int) round($normalizedBounds['width']), 'height' => (int) round($normalizedBounds['height']),
                'rotation' => (float) ($normalizedBounds['rotation'] ?? 0), 'border_radius' => 0,
                'source_object' => $name,
                'meta' => [
                    'page_mapping_confidence' => $mappingConfidence,
                ],
                'transform' => trim($node->getAttribute('ItemTransform')),
                'geometric_bounds' => trim($node->getAttribute('GeometricBounds')),
            ];
            $polygon = $this->extractPolygonPoints($node, $bounds);
            if (! empty($polygon)) $frame['polygon_points'] = $polygon;

            $pages[$pageNumber]['frames'][] = $frame;
        }

        return ['pages' => array_values($pages), 'debug' => ['spread' => basename($spreadFile), 'pages_detected' => count($spreadPages)]];
    }

    private function buildStoryMap(array $storyFiles): array
    {
        $map = [];
        foreach ($storyFiles as $storyFile) {
            $dom = new DOMDocument();
            $dom->load($storyFile);
            $xp = new DOMXPath($dom);
            $storyNode = $xp->query('//*[local-name()="Story"]')->item(0);
            if (! $storyNode instanceof DOMElement) continue;
            $id = (string) $storyNode->getAttribute('Self');
            if ($id === '') continue;
            $contents = [];
            foreach ($xp->query('.//*[local-name()="Content"]', $storyNode) ?: [] as $contentNode) {
                $contents[] = trim((string) $contentNode->textContent);
            }
            $text = trim(implode(' ', array_filter($contents)));
            $map[$id] = ['text' => $text, 'style' => ['font_family' => null, 'font_size' => null, 'font_weight' => null, 'text_align' => null, 'color' => '#000000']];
        }
        return $map;
    }

    private function readDesignMapReferences(string $tmpDir): array
    {
        $designMap = $tmpDir.'/designmap.xml';
        if (! is_file($designMap)) return ['found' => false, 'spreads' => [], 'stories' => [], 'resources' => []];
        $xml = simplexml_load_file($designMap);
        if (! $xml instanceof SimpleXMLElement) return ['found' => false, 'spreads' => [], 'stories' => [], 'resources' => []];
        $all = $xml->xpath('//@src') ?: [];
        $refs = ['spreads' => [], 'stories' => [], 'resources' => []];
        foreach ($all as $src) {
            $path = trim((string) $src);
            if (Str::startsWith($path, 'Spreads/')) $refs['spreads'][] = $path;
            if (Str::startsWith($path, 'Stories/')) $refs['stories'][] = $path;
            if (Str::startsWith($path, 'Resources/')) $refs['resources'][] = $path;
        }
        return ['found' => true] + $refs;
    }

    private function resolveFiles(string $tmpDir, array $relativeFiles, string $fallbackGlob): array
    {
        $paths = [];
        foreach ($relativeFiles as $relative) {
            $full = $tmpDir.'/'.ltrim($relative, '/');
            if (is_file($full)) $paths[] = $full;
        }
        if (empty($paths)) $paths = glob($tmpDir.'/'.$fallbackGlob) ?: [];
        natsort($paths);
        return array_values($paths);
    }

    private function extractPolygonPoints(DOMElement $node, array $bounds): array
    {
        if ($node->localName !== 'Polygon') return [];
        $xp = new DOMXPath($node->ownerDocument);
        $result = [];
        foreach ($xp->query('.//*[local-name()="PathPointType"]', $node) ?: [] as $point) {
            if (! $point instanceof DOMElement) continue;
            $anchor = trim($point->getAttribute('Anchor'));
            if ($anchor === '') continue;
            $parts = preg_split('/\s+/', $anchor);
            if (count($parts) < 2) continue;
            $result[] = ['x' => (float) $parts[0], 'y' => (float) $parts[1]];
        }
        return $result;
    }

    private function extractBoundsFromNode(DOMElement $node): ?array { /* same as previous */
        $rotation = 0.0; $tx = 0.0; $ty = 0.0; $transform = trim($node->getAttribute('ItemTransform')); if ($transform !== '') { $parts = preg_split('/\s+/', $transform); $a = (float) ($parts[0] ?? 1); $b = (float) ($parts[1] ?? 0); $tx = (float) ($parts[4] ?? 0); $ty = (float) ($parts[5] ?? 0); $rotation = round(rad2deg(atan2($b, $a)), 2);} $geo = trim($node->getAttribute('GeometricBounds')); if ($geo !== '') { $parts = preg_split('/\s+/', $geo); if (count($parts) === 4) { [$top, $left, $bottom, $right] = array_map('floatval', $parts); return ['x'=>$this->convertPointToPx($left + $tx),'y'=>$this->convertPointToPx($top + $ty),'width'=>$this->convertPointToPx(abs($right - $left)),'height'=>$this->convertPointToPx(abs($bottom - $top)),'rotation'=>$rotation];}} return null;
    }
    private function isPhotoFrameNode(DOMElement $node, ?array $bounds): bool { $name = Str::lower($node->getAttribute('Name').' '.$node->getAttribute('Label').' '.$node->getAttribute('Self')); $type = $node->localName; if (in_array($type, ['Rectangle','Polygon','Oval','GraphicLine'], true) && $this->hasGraphicChild($node)) return true; if (Str::contains($name, ['photo','foto','image','frame','picture'])) return true; return in_array(Str::lower($node->getAttribute('ContentType')), ['graphictype','graphic'], true); }
    private function hasGraphicChild(DOMElement $node): bool { foreach (['Image','PDF','EPS','Graphic','FrameFittingOption'] as $t) if ($this->hasChildTag($node, $t)) return true; return false; }
    private function hasChildTag(DOMElement $node, string $tag): bool { $xp = new DOMXPath($node->ownerDocument); return ($xp->query('.//*[local-name()="'.$tag.'"]', $node)?->length ?? 0) > 0; }
    private function convertPointToPx(float $value): float { return $value * self::POINT_TO_PX; }
    private function extractSpreadPages($pageNodes, string $spreadFile): array { $pages=[];$index=1; foreach($pageNodes ?: [] as $pageNode){ if(!$pageNode instanceof DOMElement) continue; $bounds=$this->extractBoundsFromNode($pageNode); if(!$bounds) continue; $pages[]=['page_number'=>$index++,'spread_file'=>basename($spreadFile),'self'=>$pageNode->getAttribute('Self'),'x'=>$bounds['x'],'y'=>$bounds['y'],'width'=>$bounds['width'],'height'=>$bounds['height']]; } return $pages; }
    private function normalizeObjectBoundsToPage(array $bounds, array $pages, int $schemaW, int $schemaH, bool $allowOutOfBounds): array { if (empty($pages)) return [null, 'low', null]; $cx = $bounds['x'] + ($bounds['width'] / 2); $cy = $bounds['y'] + ($bounds['height'] / 2); $best = null; $confidence='low'; $bestDist=PHP_FLOAT_MAX; foreach ($pages as $p) { $inside = $cx >= $p['x'] && $cx <= ($p['x']+$p['width']) && $cy >= $p['y'] && $cy <= ($p['y']+$p['height']); if ($inside) { $best=$p; $confidence='high'; break; } $dx = max($p['x']-$cx, 0, $cx-($p['x']+$p['width'])); $dy = max($p['y']-$cy, 0, $cy-($p['y']+$p['height'])); $d = sqrt($dx*$dx + $dy*$dy); if ($d < $bestDist) { $bestDist=$d; $best=$p; $confidence='medium'; }} if (! $best) return [null, 'low', null]; $scaleX = $schemaW / max($best['width'], 1); $scaleY = $schemaH / max($best['height'], 1); $x = ($bounds['x'] - $best['x']) * $scaleX; $y = ($bounds['y'] - $best['y']) * $scaleY; $w = $bounds['width'] * $scaleX; $h = $bounds['height'] * $scaleY; if (! $allowOutOfBounds) { $x=max(0,$x);$y=max(0,$y); if($x+$w>$schemaW) $w=$schemaW-$x; if($y+$h>$schemaH) $h=$schemaH-$y; } if ($w <= 1 || $h <= 1) return [null,$confidence,$best['page_number'] ?? null]; return [[ 'x'=>$x, 'y'=>$y, 'width'=>$w, 'height'=>$h, 'rotation'=>$bounds['rotation'] ?? 0 ], $confidence, $best['page_number'] ?? null]; }
    private function isDuplicateFrame(array $a, array $b): bool { $tolerance = 3; return abs(((float) $a['x']) - ((float) $b['x'])) <= $tolerance && abs(((float) $a['y']) - ((float) $b['y'])) <= $tolerance && abs(((float) $a['width']) - ((float) $b['width'])) <= $tolerance && abs(((float) $a['height']) - ((float) $b['height'])) <= $tolerance; }
    private function resolvePageBackgroundUrl(PhotobookContributorDesign $design, int $pageNumber): ?string { $stored = $design->page_previews; if (is_array($stored) && isset($stored[$pageNumber])) return asset('storage/'.ltrim((string) $stored[$pageNumber], '/')); return null; }

    private function withExtractedIdml(PhotobookContributorDesign $design, callable $callback): mixed
    {
        $relativePath = $this->normalizePublicPath($design->package_idml_file ?: $design->idml_file);
        if (empty($relativePath) || ! Storage::disk('public')->exists($relativePath)) throw new RuntimeException('File IDML tidak ditemukan di storage public.');
        $realPath = Storage::disk('public')->path($relativePath);
        $tmpBaseDir = storage_path('app/tmp/photobook/idml');
        if (! is_dir($tmpBaseDir) && ! mkdir($tmpBaseDir, 0775, true) && ! is_dir($tmpBaseDir)) throw new RuntimeException("Gagal membuat folder temporary IDML: {$tmpBaseDir}");
        $tmpDir = $tmpBaseDir.'/design-'.$design->id.'-'.uniqid('', true);
        if (! mkdir($tmpDir, 0775, true) && ! is_dir($tmpDir)) throw new RuntimeException('Gagal membuat direktori temporary untuk parser IDML.');
        try { $this->extractZip($realPath, $tmpDir); return $callback($tmpDir, $relativePath); }
        catch (\Throwable $e) { Log::error('Gagal parse IDML schema', ['design_id' => $design->id, 'message' => $e->getMessage()]); throw $e; }
        finally { $this->deleteDirectory($tmpDir); }
    }
    private function extractZip(string $idmlPath, string $targetDir): void { $zip = new ZipArchive(); if ($zip->open($idmlPath) !== true) throw new RuntimeException('File IDML tidak valid atau corrupt.'); $zip->extractTo($targetDir); $zip->close(); }
    private function resolvePageDimensions(PhotobookContributorDesign $design, string $tmpDir): array { $size = $this->resolveCanvasSizeFromDesignSize($design->size ?: $design->page_size); return [(int) $size['width'], (int) $size['height']]; }
    private function resolveCanvasSizeFromDesignSize(?string $size): array { $normalized = strtolower(str_replace([' ', '×'], ['', 'x'], (string) $size)); if (preg_match('/^(\d+(?:\.\d+)?)x(\d+(?:\.\d+)?)$/', $normalized, $m)) { $w = (float) $m[1]; $h = (float) $m[2]; if ($w > 0 && $h > 0) { if ($w >= $h) return ['width' => 3000, 'height' => (int) round(3000 * ($h / $w))]; return ['width' => 2000, 'height' => (int) round(2000 * ($h / $w))]; }} return ['width'=>2000,'height'=>3000]; }
    private function normalizePublicPath(?string $path): ?string { if(empty($path)) return null; $n=trim($path); $n=preg_replace('#^https?://[^/]+/#','',$n); $n=preg_replace('#^/?public/storage/#','',$n); $n=preg_replace('#^/?storage/app/public/#','',$n); $n=preg_replace('#^/?storage/#','',$n); return ltrim((string)$n,'/'); }
    private function deleteDirectory(string $directory): void { if(!\is_dir($directory)) return; foreach(scandir($directory) ?: [] as $item){ if(in_array($item,['.','..'],true)) continue; $path=$directory.'/'.$item; \is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);} @rmdir($directory); }
}
