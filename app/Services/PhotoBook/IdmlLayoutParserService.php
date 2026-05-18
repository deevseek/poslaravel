<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class IdmlLayoutParserService
{
    private const POINT_TO_PX = 1.333333;

    public function parseToSchema(PhotobookContributorDesign $design, bool $debug = false, bool $allowOutOfBounds = false): array
    {
        return $this->withExtractedIdml($design, function (string $tmpDir, string $relativePath) use ($design, $debug, $allowOutOfBounds) {
            $spreadFiles = $this->listSpreadFiles($tmpDir);
            [$pageWidth, $pageHeight] = $this->resolvePageDimensions($design);

            $pages = [];
            $frameCounter = 1;
            $textCounter = 1;
            $debugSpreads = [];
            $rejectedTextFrames = 0;

            foreach (array_values($spreadFiles) as $spreadIndex => $spreadFile) {
                $analysis = $this->analyzeSpread($spreadFile, $pageWidth, $pageHeight, $spreadIndex, true, $allowOutOfBounds);
                $debugSpreads[] = $analysis['debug'];

                $frames = [];
                $texts = [];
                foreach ($analysis['objects'] as $object) {
                    if ($object['node_name'] === 'TextFrame') {
                        $textBounds = $this->clampBoundsToPage($object['bounds'], $pageWidth, $pageHeight);
                        if ($textBounds === null) {
                            $rejectedTextFrames++;
                            continue;
                        }

                        $texts[] = [
                            'id' => 'text_'.$textCounter++, 'type' => 'text',
                            'x' => (int) round($textBounds['x']), 'y' => (int) round($textBounds['y']),
                            'width' => (int) round($textBounds['width']), 'height' => (int) round($textBounds['height']),
                            'text' => '', 'font_size' => 24,
                        ];
                        continue;
                    }
                    if (! $object['accepted']) continue;
                    $frameBounds = $this->clampBoundsToPage($object['bounds'], $pageWidth, $pageHeight);
                    if ($frameBounds === null) {
                        continue;
                    }

                    $newFrame = [
                        'id' => 'idml_frame_'.$frameCounter, 'type' => 'photo',
                        'x' => (int) round($frameBounds['x']), 'y' => (int) round($frameBounds['y']),
                        'width' => (int) round($frameBounds['width']), 'height' => (int) round($frameBounds['height']),
                        'rotation' => (float) ($frameBounds['rotation'] ?? 0), 'border_radius' => 0,
                        'placeholder' => 'Foto '.$frameCounter, 'source_object' => $object['node_name'],
                        'meta' => ['page_mapping_confidence' => $object['page_mapping_confidence'] ?? 'high'],
                    ];

                    $alreadyExists = collect($frames)->contains(
                        fn (array $frame) => $this->isDuplicateFrame($frame, $newFrame)
                    );
                    if ($alreadyExists) {
                        Log::debug('Photobook IDML duplicate frame skipped.', [
                            'design_id' => $design->id,
                            'spread_index' => $spreadIndex + 1,
                            'frame' => $newFrame,
                        ]);
                        continue;
                    }

                    $frames[] = [
                        ...$newFrame,
                    ];
                    $frameCounter++;
                }

                $bg = $this->resolvePageBackgroundUrl($design, $spreadIndex + 1);
                $pages[] = ['page_number' => $spreadIndex + 1, 'background_color' => '#FFFFFF', 'background_url' => $bg, 'preview_url' => $bg, 'background_missing' => empty($bg), 'assets' => [], 'frames' => $frames, 'texts' => $texts];
            }

            return [
                'version' => '1.0', 'source' => 'idml', 'unit' => 'px',
                'page_width' => $pageWidth, 'page_height' => $pageHeight, 'pages' => $pages,
                'meta' => ['parser' => 'IdmlLayoutParserService', 'generated_at' => now()->toDateTimeString(), 'source_file' => $relativePath, 'spread_debug' => $debug ? $debugSpreads : null, 'rejected_text_frames' => $rejectedTextFrames],
            ];
        });
    }

    public function debugIdml(PhotobookContributorDesign $design): array
    {
        return $this->withExtractedIdml($design, function (string $tmpDir) use ($design) {
            [$pageWidth] = $this->resolvePageDimensions($design);
            $spreadFiles = $this->listSpreadFiles($tmpDir);
            $spreads = [];
            foreach ($spreadFiles as $i => $spreadFile) {
                $spreads[] = $this->analyzeSpread($spreadFile, $pageWidth, $pageWidth, $i, false)['debug'];
            }
            return ['has_designmap' => \file_exists($tmpDir.'/designmap.xml'), 'spreads' => $spreads, 'spread_files' => array_map(fn($p)=>'Spreads/'.basename($p), $spreadFiles)];
        });
    }

    private function analyzeSpread(string $spreadFile, int $schemaPageWidth, int $schemaPageHeight, int $spreadIndex, bool $includeCandidates, bool $allowOutOfBounds = false): array
    {
        $dom = new DOMDocument();
        $dom->load($spreadFile);
        $xpath = new DOMXPath($dom);
        $allPages = $xpath->query('//*[local-name()="Page"]');
        $spreadPages = $this->extractSpreadPages($allPages, $spreadFile);
        $nodes = $xpath->query('//*[local-name()="Rectangle" or local-name()="TextFrame" or local-name()="Image" or local-name()="Polygon" or local-name()="Oval" or local-name()="GraphicLine" or local-name()="Group"]');

        $counts = ['Page' => $allPages?->length ?? 0, 'Rectangle' => 0, 'TextFrame' => 0, 'Image' => 0, 'Polygon' => 0, 'Oval' => 0, 'Group' => 0, 'GraphicLine' => 0];
        $objects = []; $samples = ['Rectangle'=>[], 'TextFrame'=>[], 'Image'=>[]];
        $candidate = 0; $accepted = 0; $rejectedReasons = [];

        foreach ($nodes ?: [] as $node) {
            if (! $node instanceof DOMElement) continue;
            $name = $node->localName;
            if (! isset($counts[$name])) continue;
            $counts[$name]++;

            $bounds = $this->extractBoundsFromNode($node);
            $isCandidate = $this->isPhotoFrameNode($node, $bounds);
            if ($isCandidate) $candidate++;

            $acceptedNode = false; $reject = null;
            if ($name === 'TextFrame') {
                $acceptedNode = $bounds !== null;
            } elseif ($isCandidate) {
                if ($bounds === null) $reject = 'no bounds';
                elseif (($bounds['width'] ?? 0) <= 50 || ($bounds['height'] ?? 0) <= 50) $reject = 'too small';
                else $acceptedNode = true;
            }
            if ($name !== 'TextFrame' && $isCandidate && ! $acceptedNode && $reject) $rejectedReasons[$reject] = ($rejectedReasons[$reject] ?? 0) + 1;
            if ($acceptedNode && $name !== 'TextFrame') $accepted++;

            if (in_array($name, ['Rectangle','TextFrame','Image'], true) && count($samples[$name]) < 10) {
                $samples[$name][] = ['self'=>$node->getAttribute('Self'),'name'=>$node->getAttribute('Name'),'label'=>$node->getAttribute('Label'),'content_type'=>$node->getAttribute('ContentType'),'item_transform'=>$node->getAttribute('ItemTransform'),'geometric_bounds'=>$node->getAttribute('GeometricBounds'),'has_image_child'=>$this->hasGraphicChild($node),'has_path_geometry'=>$this->hasChildTag($node,'PathGeometry')];
            }

            if ($includeCandidates && $bounds !== null) {
                [$normalizedBounds, $confidence, $assignedPage] = $this->normalizeObjectBoundsToPage($bounds, $spreadPages, $schemaPageWidth, $schemaPageHeight, $allowOutOfBounds);
                if ($normalizedBounds !== null) {
                    $objects[] = ['node_name'=>$name,'bounds'=>$normalizedBounds,'accepted'=>$acceptedNode,'page_mapping_confidence'=>$confidence,'assigned_page'=>$assignedPage];
                }
            }
        }

        if ($accepted === 0 && $includeCandidates) {
            foreach ($nodes ?: [] as $node) {
                if (! $node instanceof DOMElement || $node->localName !== 'Rectangle') continue;
                $bounds = $this->extractBoundsFromNode($node);
                if ($bounds && $bounds['width'] > 50 && $bounds['height'] > 50) {
                    $objects[] = ['node_name'=>'Rectangle','bounds'=>$bounds,'accepted'=>true,'page_mapping_confidence'=>'low'];
                    $accepted++;
                }
            }
        }

        return ['objects'=>$objects,'debug'=>['spread'=>basename($spreadFile),'pages_detected'=>count($spreadPages),'pages'=>$spreadPages,'counts'=>$counts,'candidate_frames'=>$candidate,'accepted_frames'=>$accepted,'rejected'=>$rejectedReasons,'samples'=>$samples]];
    }

    private function extractBoundsFromNode(DOMElement $node): ?array
    {
        $rotation = 0.0; $tx = 0.0; $ty = 0.0;
        $transform = trim($node->getAttribute('ItemTransform'));
        if ($transform !== '') {
            $parts = preg_split('/\s+/', $transform);
            $a = (float) ($parts[0] ?? 1); $b = (float) ($parts[1] ?? 0);
            $tx = (float) ($parts[4] ?? 0); $ty = (float) ($parts[5] ?? 0);
            $rotation = round(rad2deg(atan2($b, $a)), 2);
        }

        $geo = trim($node->getAttribute('GeometricBounds'));
        if ($geo !== '') {
            $parts = preg_split('/\s+/', $geo);
            if (count($parts) === 4) {
                [$top, $left, $bottom, $right] = array_map('floatval', $parts);
                return ['x'=>$this->convertPointToPx($left + $tx),'y'=>$this->convertPointToPx($top + $ty),'width'=>$this->convertPointToPx(abs($right - $left)),'height'=>$this->convertPointToPx(abs($bottom - $top)),'rotation'=>$rotation];
            }
        }

        $xpath = new DOMXPath($node->ownerDocument);
        $points = $xpath->query('.//*[local-name()="PathPointType"]', $node);
        $xs=[];$ys=[];
        foreach ($points ?: [] as $point) {
            if (! $point instanceof DOMElement) continue;
            $anchor = trim($point->getAttribute('Anchor'));
            if ($anchor === '') continue;
            $p = preg_split('/\s+/', $anchor);
            if (count($p) < 2) continue;
            $xs[] = (float) $p[0]; $ys[] = (float) $p[1];
        }
        if (count($xs) > 1 && count($ys) > 1) {
            $minX = min($xs) + $tx; $maxX = max($xs) + $tx; $minY = min($ys) + $ty; $maxY = max($ys) + $ty;
            return ['x'=>$this->convertPointToPx($minX),'y'=>$this->convertPointToPx($minY),'width'=>$this->convertPointToPx(abs($maxX - $minX)),'height'=>$this->convertPointToPx(abs($maxY - $minY)),'rotation'=>$rotation];
        }

        return null;
    }

    private function isPhotoFrameNode(DOMElement $node, ?array $bounds): bool
    {
        $name = Str::lower($node->getAttribute('Name').' '.$node->getAttribute('Label').' '.$node->getAttribute('Self'));
        $type = $node->localName;
        if ($type === 'Rectangle' && $this->hasChildTag($node, 'Image')) return true;
        if ($type === 'Rectangle' && Str::lower($node->getAttribute('ContentType')) === 'graphictype') return true;
        if (in_array($type, ['Rectangle','Polygon','Oval'], true) && $this->hasChildTag($node, 'PathGeometry') && $bounds && $bounds['width'] > 50 && $bounds['height'] > 50) return true;
        if (Str::contains($name, ['photo','foto','image','frame','picture'])) return true;
        return $this->hasGraphicChild($node);
    }
    private function hasGraphicChild(DOMElement $node): bool { foreach (['Image','PDF','EPS','Graphic'] as $t) if ($this->hasChildTag($node, $t)) return true; return false; }
    private function hasChildTag(DOMElement $node, string $tag): bool { $xp = new DOMXPath($node->ownerDocument); return ($xp->query('.//*[local-name()="'.$tag.'"]', $node)?->length ?? 0) > 0; }
    private function findAncestorByName(DOMNode $node, string $name): ?DOMNode { $cur = $node->parentNode; while ($cur) { if ($cur instanceof DOMElement && $cur->localName === $name) return $cur; $cur = $cur->parentNode; } return null; }
    private function convertPointToPx(float $value): float { return $value * self::POINT_TO_PX; }


    private function extractSpreadPages($pageNodes, string $spreadFile): array
    {
        $pages = [];
        $index = 1;
        foreach ($pageNodes ?: [] as $pageNode) {
            if (! $pageNode instanceof DOMElement) continue;
            $bounds = $this->extractBoundsFromNode($pageNode);
            if (! $bounds) continue;
            $pages[] = [
                'page_number' => $index++,
                'spread_file' => basename($spreadFile),
                'self' => $pageNode->getAttribute('Self'),
                'name' => $pageNode->getAttribute('Name'),
                'x' => $bounds['x'], 'y' => $bounds['y'], 'width' => $bounds['width'], 'height' => $bounds['height'],
            ];
        }
        return $pages;
    }

    private function normalizeObjectBoundsToPage(array $bounds, array $pages, int $schemaW, int $schemaH, bool $allowOutOfBounds): array
    {
        if (empty($pages)) return [null, 'low', null];
        $cx = $bounds['x'] + ($bounds['width'] / 2); $cy = $bounds['y'] + ($bounds['height'] / 2);
        $best = null; $confidence='low'; $bestDist=PHP_FLOAT_MAX;
        foreach ($pages as $p) {
            $inside = $cx >= $p['x'] && $cx <= ($p['x']+$p['width']) && $cy >= $p['y'] && $cy <= ($p['y']+$p['height']);
            if ($inside) { $best=$p; $confidence='high'; break; }
            $dx = max($p['x']-$cx, 0, $cx-($p['x']+$p['width']));
            $dy = max($p['y']-$cy, 0, $cy-($p['y']+$p['height']));
            $d = sqrt($dx*$dx + $dy*$dy);
            if ($d < $bestDist) { $bestDist=$d; $best=$p; $confidence='medium'; }
        }
        if (! $best) return [null, 'low', null];
        $scaleX = $schemaW / max($best['width'], 1); $scaleY = $schemaH / max($best['height'], 1);
        $x = ($bounds['x'] - $best['x']) * $scaleX; $y = ($bounds['y'] - $best['y']) * $scaleY;
        $w = $bounds['width'] * $scaleX; $h = $bounds['height'] * $scaleY;
        if (! $allowOutOfBounds) {
            $x = max(0, $x); $y = max(0, $y);
            if ($x + $w > $schemaW) $w = $schemaW - $x;
            if ($y + $h > $schemaH) $h = $schemaH - $y;
        }
        if (! $allowOutOfBounds && ($x < 0 || $y < 0 || $w <= 0 || $h <= 0 || $w < 50 || $h < 50)) return [null, $confidence, $best['page_number'] ?? null];
        return [[ 'x'=>$x, 'y'=>$y, 'width'=>$w, 'height'=>$h, 'rotation'=>$bounds['rotation'] ?? 0 ], $confidence, $best['page_number'] ?? null];
    }

    private function clampBoundsToPage(array $bounds, int $pageWidth, int $pageHeight): ?array
    {
        $x = (float) ($bounds['x'] ?? 0);
        $y = (float) ($bounds['y'] ?? 0);
        $width = (float) ($bounds['width'] ?? 0);
        $height = (float) ($bounds['height'] ?? 0);

        if ($x < 0) {
            $width += $x;
            $x = 0;
        }

        if ($y < 0) {
            $height += $y;
            $y = 0;
        }

        if ($x + $width > $pageWidth) {
            $width = $pageWidth - $x;
        }

        if ($y + $height > $pageHeight) {
            $height = $pageHeight - $y;
        }

        if ($width < 50 || $height < 50) {
            return null;
        }

        return [
            'x' => $x,
            'y' => $y,
            'width' => $width,
            'height' => $height,
            'rotation' => (float) ($bounds['rotation'] ?? 0),
        ];
    }

    private function isDuplicateFrame(array $a, array $b): bool
    {
        $tolerance = 3;

        return abs(((float) $a['x']) - ((float) $b['x'])) <= $tolerance
            && abs(((float) $a['y']) - ((float) $b['y'])) <= $tolerance
            && abs(((float) $a['width']) - ((float) $b['width'])) <= $tolerance
            && abs(((float) $a['height']) - ((float) $b['height'])) <= $tolerance;
    }

    private function resolvePageBackgroundUrl(PhotobookContributorDesign $design, int $pageNumber): ?string
    {
        $stored = $design->page_previews;
        if (is_array($stored) && isset($stored[$pageNumber])) {
            return asset('storage/'.ltrim((string) $stored[$pageNumber], '/'));
        }
        $base = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/pages";
        $variants = ["page-{$pageNumber}.png","page-{$pageNumber}.jpg","page-{$pageNumber}.jpeg","page-{$pageNumber}.webp"];
        foreach ($variants as $f) {
            $path = $base.'/'.$f;
            if (Storage::disk('public')->exists($path)) return Storage::url($path);
        }
        return null;
    }

    private function withExtractedIdml(PhotobookContributorDesign $design, callable $callback): mixed
    {
        $relativePath = $this->normalizePublicPath($design->idml_file);
        if (empty($relativePath) || ! Storage::disk('public')->exists($relativePath)) throw new RuntimeException('File IDML tidak ditemukan di storage public.');
        $realPath = Storage::disk('public')->path($relativePath);
        $tmpDir = storage_path('app/tmp/idml_'.Str::uuid());
        if (! \mkdir($tmpDir, 0775, true) && ! \is_dir($tmpDir)) throw new RuntimeException('Gagal membuat direktori temporary untuk parser IDML.');
        try { $this->extractZip($realPath, $tmpDir); if (! \file_exists($tmpDir.'/designmap.xml')) throw new RuntimeException('designmap.xml tidak ditemukan di dalam file IDML.'); return $callback($tmpDir, $relativePath); }
        catch (\Throwable $e) { Log::error('Gagal parse IDML schema', ['design_id' => $design->id, 'message' => $e->getMessage()]); throw $e; }
        finally { $this->deleteDirectory($tmpDir); }
    }
    private function listSpreadFiles(string $tmpDir): array { $spreadFiles = glob($tmpDir.'/Spreads/Spread_*.xml') ?: []; natsort($spreadFiles); if (empty($spreadFiles)) throw new RuntimeException('Tidak ada file Spreads/Spread_*.xml pada IDML.'); return array_values($spreadFiles); }
    private function extractZip(string $idmlPath, string $targetDir): void { $zip = new ZipArchive(); if ($zip->open($idmlPath) !== true) throw new RuntimeException('Gagal membuka ZIP IDML.'); $zip->extractTo($targetDir); $zip->close(); }
    private function resolvePageDimensions(PhotobookContributorDesign $design): array { $size = strtoupper((string) ($design->size ?: $design->page_size ?: '20X30')); return preg_match('/(\d+)\s*[Xx]\s*(\d+)/', $size, $m) ? [((int)$m[1])*100, ((int)$m[2])*100] : [2000,3000]; }
    private function normalizePublicPath(?string $path): ?string { if(empty($path)) return null; $n=trim($path); $n=preg_replace('#^https?://[^/]+/#','',$n); $n=preg_replace('#^/?public/storage/#','',$n); $n=preg_replace('#^/?storage/app/public/#','',$n); $n=preg_replace('#^/?storage/#','',$n); return ltrim((string)$n,'/'); }
    private function deleteDirectory(string $directory): void { if(!\is_dir($directory)) return; foreach(scandir($directory) ?: [] as $item){ if(in_array($item,['.','..'],true)) continue; $path=$directory.'/'.$item; \is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);} @rmdir($directory); }
}
