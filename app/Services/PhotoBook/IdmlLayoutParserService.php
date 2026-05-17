<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class IdmlLayoutParserService
{
    private const POINT_TO_PX = 1.333333;

    public function parseToSchema(PhotobookContributorDesign $design): array
    {
        $relativePath = $this->normalizePublicPath($design->idml_file);
        if (empty($relativePath) || ! Storage::disk('public')->exists($relativePath)) {
            throw new RuntimeException('File IDML tidak ditemukan di storage public.');
        }
        $realPath = Storage::disk('public')->path($relativePath);
        $tmpDir = storage_path('app/tmp/idml_'.Str::uuid());
        if (! mkdir($tmpDir, 0775, true) && ! is_dir($tmpDir)) throw new RuntimeException('Gagal membuat direktori temporary untuk parser IDML.');
        try {
            $this->extractZip($realPath, $tmpDir);
            if (! file_exists($tmpDir.'/designmap.xml')) throw new RuntimeException('designmap.xml tidak ditemukan di dalam file IDML.');
            $spreadFiles = glob($tmpDir.'/Spreads/Spread_*.xml') ?: [];
            natsort($spreadFiles);
            if (empty($spreadFiles)) throw new RuntimeException('Tidak ada file Spreads/Spread_*.xml pada IDML.');
            [$pageWidth, $pageHeight] = $this->resolvePageDimensions($design);
            $pages = []; $frameCounter = 1; $textCounter = 1;
            foreach (array_values($spreadFiles) as $spreadIndex => $spreadFile) {
                $xml = simplexml_load_file($spreadFile);
                if (! $xml instanceof SimpleXMLElement) continue;
                $frames = []; $texts = [];
                foreach ($xml->xpath('//*[local-name()="Rectangle" or local-name()="Oval" or local-name()="Polygon" or local-name()="GraphicLine" or local-name()="TextFrame"]') ?: [] as $node) {
                    $nodeName = $node->getName();
                    $bounds = $this->extractBounds($node);
                    if ($bounds === null) continue;
                    if ($nodeName === 'TextFrame') {
                        $texts[] = ['id' => 'text_'.$textCounter++, 'type' => 'text', 'x' => (int) round($bounds['x']), 'y' => (int) round($bounds['y']), 'width' => (int) round($bounds['width']), 'height' => (int) round($bounds['height']), 'text' => '', 'font_size' => 24];
                        continue;
                    }
                    if (! $this->isPhotoFrame($node) && $nodeName !== 'Rectangle') continue;
                    $frames[] = ['id' => 'idml_frame_'.$frameCounter, 'type' => 'photo', 'x' => (int) round($bounds['x']), 'y' => (int) round($bounds['y']), 'width' => (int) round($bounds['width']), 'height' => (int) round($bounds['height']), 'rotation' => (float) $this->extractRotation($node), 'border_radius' => 0, 'placeholder' => 'Foto '.$frameCounter, 'source_object' => $nodeName];
                    $frameCounter++;
                }
                $pages[] = ['page_number' => $spreadIndex + 1, 'background_color' => '#FFFFFF', 'frames' => $frames, 'texts' => $texts];
            }
            return ['version' => '1.0', 'source' => 'idml', 'unit' => 'px', 'page_width' => $pageWidth, 'page_height' => $pageHeight, 'pages' => $pages, 'meta' => ['parser' => 'IdmlLayoutParserService', 'generated_at' => now()->toDateTimeString(), 'source_file' => $relativePath]];
        } catch (\Throwable $e) {
            Log::error('Gagal parse IDML schema', ['design_id' => $design->id, 'message' => $e->getMessage()]);
            throw $e;
        } finally { $this->deleteDirectory($tmpDir); }
    }
    private function extractZip(string $idmlPath, string $targetDir): void { $zip = new ZipArchive(); if ($zip->open($idmlPath) !== true) throw new RuntimeException('Gagal membuka ZIP IDML.'); $zip->extractTo($targetDir); $zip->close(); }
    private function extractBounds(SimpleXMLElement $node): ?array
    {
        $geo = (string) ($node->attributes()['GeometricBounds'] ?? '');
        if ($geo !== '') { $parts = preg_split('/\s+/', trim($geo)); if (count($parts) === 4) return $this->normalizeBounds(array_map('floatval', $parts)); }
        $transform = (string) ($node->attributes()['ItemTransform'] ?? '');
        if ($transform !== '') { $parts = array_values(array_filter(preg_split('/\s+/', trim($transform)))); if (count($parts) >= 6) { return ['x' => $this->convertPointToPx((float) $parts[4]), 'y' => $this->convertPointToPx((float) $parts[5]), 'width' => 0, 'height' => 0]; }}
        return null;
    }
    private function extractRotation(SimpleXMLElement $node): float { $parts = preg_split('/\s+/', trim((string) ($node->attributes()['ItemTransform'] ?? ''))); if (!is_array($parts) || count($parts) < 2) return 0; return round(rad2deg(atan2((float)$parts[1], (float)$parts[0])), 2); }
    private function isPhotoFrame(SimpleXMLElement $node): bool { $name = Str::lower((string) ($node->attributes()['Name'] ?? '')); $label = Str::lower((string) ($node->attributes()['Label'] ?? '')); $contentType = Str::lower((string) ($node->attributes()['ContentType'] ?? '')); if (Str::contains($name.' '.$label, ['photo','foto','image','frame'])) return true; if (Str::contains($contentType, 'graphic')) return true; return ! empty($node->xpath('.//*[local-name()="Image"]')); }
    private function convertPointToPx(float $value): float { return $value * self::POINT_TO_PX; }
    private function normalizeBounds(array $bounds): array { [$top, $left, $bottom, $right] = $bounds; return ['x'=>$this->convertPointToPx($left),'y'=>$this->convertPointToPx($top),'width'=>$this->convertPointToPx(abs($right-$left)),'height'=>$this->convertPointToPx(abs($bottom-$top))]; }
    private function resolvePageDimensions(PhotobookContributorDesign $design): array { $size = strtoupper((string) ($design->size ?: $design->page_size ?: '20X30')); return preg_match('/(\d+)\s*[Xx]\s*(\d+)/', $size, $m) ? [((int)$m[1])*100, ((int)$m[2])*100] : [2000,3000]; }
    private function normalizePublicPath(?string $path): ?string { if(empty($path)) return null; $n=trim($path); $n=preg_replace('#^https?://[^/]+/#','',$n); $n=preg_replace('#^/?public/storage/#','',$n); $n=preg_replace('#^/?storage/app/public/#','',$n); $n=preg_replace('#^/?storage/#','',$n); return ltrim((string)$n,'/'); }
    private function deleteDirectory(string $directory): void { if(!is_dir($directory)) return; foreach(scandir($directory) ?: [] as $item){ if(in_array($item,['.','..'],true)) continue; $path=$directory.'/'.$item; is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);} @rmdir($directory); }
}
