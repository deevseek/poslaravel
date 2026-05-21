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
    public function parseToSchema(PhotobookContributorDesign $design, bool $debug = false, bool $allowOutOfBounds = false): array
    {
        return $this->withExtractedIdml($design, function (string $tmpDir, string $relativePath) use ($design, $debug, $allowOutOfBounds) {
            $references = $this->readDesignMapReferences($tmpDir);
            $spreadFiles = $this->resolveFiles($tmpDir, $references['spreads'] ?? [], 'Spreads/*.xml');
            $storyFiles = $this->resolveFiles($tmpDir, $references['stories'] ?? [], 'Stories/*.xml');
            $storyMap = $this->buildStoryMap($storyFiles);
            [$schemaW, $schemaH] = $this->resolvePageDimensions($design, $tmpDir);

            $pagesByNumber = [];
            $spreadDebug = [];
            $stats = ['Rectangle' => 0, 'Polygon' => 0, 'Oval' => 0, 'inner_spreads' => 0, 'objects_with_image' => 0, 'accepted' => 0, 'rejected' => []];

            foreach ($spreadFiles as $spreadFile) {
                $analysis = $this->analyzeSpread($spreadFile, $schemaW, $schemaH, $storyMap, $allowOutOfBounds, $stats);
                $spreadDebug[] = $analysis['debug'];
                foreach ($analysis['pages'] as $page) {
                    $num = (int) $page['page_number'];
                    if ($num < 1) continue;
                    if (!isset($pagesByNumber[$num])) $pagesByNumber[$num] = ['page_number' => $num, 'frames' => [], 'texts' => []];
                    $pagesByNumber[$num]['frames'] = array_merge($pagesByNumber[$num]['frames'], $page['frames']);
                    $pagesByNumber[$num]['texts'] = array_merge($pagesByNumber[$num]['texts'], $page['texts']);
                }
            }

            ksort($pagesByNumber);
            $frameCounter = 1; $textCounter = 1;
            $pages = [];
            foreach ($pagesByNumber as $pageNumber => $page) {
                foreach ($page['frames'] as &$frame) {
                    $frame['id'] = 'idml_frame_'.$frameCounter;
                    $frame['placeholder'] = 'Foto '.$frameCounter;
                    $frameCounter++;
                }
                unset($frame);
                foreach ($page['texts'] as &$text) {
                    $text['id'] = 'idml_text_'.$textCounter++;
                }
                unset($text);

                $bg = $this->resolvePageBackgroundUrl($design, (int) $pageNumber);
                $pages[] = ['page_number' => (int)$pageNumber, 'background_url' => $bg, 'preview_url' => $bg, 'background_missing' => empty($bg), 'frames' => $page['frames'], 'texts' => $page['texts']];
            }

            return [
                'version' => '1.0', 'source' => 'idml_package', 'parser' => 'IdmlZipParserService',
                'page_width' => $schemaW, 'page_height' => $schemaH, 'schema_pages_count' => count($pages), 'pages' => $pages,
                'meta' => [
                    'idml_file' => $relativePath, 'generated_at' => now()->toDateTimeString(), 'designmap_found' => $references['found'] ?? false,
                    'spreads_detected' => count($spreadFiles), 'stories_count' => count($storyFiles), 'pages_detected' => count($pages), 'inner_spreads_with_pagecount' => (int) ($stats['inner_spreads'] ?? 0),
                    'graphic_containers_scanned' => $stats,
                    'photo_frames_detected' => max(0, $frameCounter - 1), 'text_frames_detected' => max(0, $textCounter - 1),
                    'spread_debug' => $debug ? $spreadDebug : null,
                ],
            ];
        });
    }

    public function debugIdml(PhotobookContributorDesign $design): array { $schema = $this->parseToSchema($design, true, true); return ['idml_zip_valid'=>true, 'schema'=>$schema] + ($schema['meta'] ?? []); }

    private function analyzeSpread(string $spreadFile, int $schemaW, int $schemaH, array $storyMap, bool $allowOutOfBounds, array &$stats): array
    {
        $dom = new DOMDocument(); $dom->load($spreadFile); $xp = new DOMXPath($dom);
        $spreadNode = $this->extractInnerSpreadNode($xp);
        if (!$spreadNode) return ['pages'=>[], 'debug'=>['spread'=>basename($spreadFile), 'error'=>'inner_spread_not_found']];
        $stats['inner_spreads']++;

        $spreadPages = $this->extractSpreadPages($xp, $spreadNode);
        $pages = [];
        foreach ($spreadPages as $p) $pages[$p['page_number']] = ['page_number'=>$p['page_number'], 'frames'=>[], 'texts'=>[]];

        $nodes = $xp->query('.//*[local-name()="Rectangle" or local-name()="Polygon" or local-name()="Oval" or local-name()="TextFrame"]', $spreadNode);
        foreach ($nodes ?: [] as $node) {
            if (!$node instanceof DOMElement) continue;
            if (in_array($node->localName, ['Rectangle','Polygon','Oval'], true)) $stats[$node->localName]++;

            $geometry = $this->extractObjectGeometry($xp, $node);
            $hasImageChild = $this->hasChildTag($xp, $node, 'Image');
            if ($hasImageChild && in_array($node->localName, ['Rectangle','Polygon','Oval'], true)) $stats['objects_with_image']++;
            if (!$geometry) { $stats['rejected'][]=['spread'=>basename($spreadFile),'self'=>$node->getAttribute('Self'),'type'=>$node->localName,'has_image_child'=>$hasImageChild,'bounds_valid'=>false,'mapped_page'=>null,'reason'=>'missing_geometry']; continue; }
            [$normalized, $conf, $pageNumber, $page] = $this->mapBoundsToPage($geometry['bounds'], $spreadPages, $schemaW, $schemaH, $allowOutOfBounds);
            if (!$normalized || !$pageNumber || !isset($pages[$pageNumber])) { $stats['rejected'][]=['spread'=>basename($spreadFile),'self'=>$node->getAttribute('Self'),'type'=>$node->localName,'has_image_child'=>$hasImageChild,'bounds_valid'=>true,'mapped_page'=>$pageNumber,'reason'=>'page_mapping_failed']; continue; }

            if ($node->localName === 'TextFrame') {
                $storyId = (string)$node->getAttribute('ParentStory'); $story = $storyMap[$storyId] ?? ['text'=>'','style'=>[]];
                $pages[$pageNumber]['texts'][] = ['type'=>'text','source_object'=>'TextFrame','source_object_id'=>$node->getAttribute('Self'),'source_story'=>$storyId,'text'=>$story['text'] ?? '', 'editable'=>true,'x'=>(int)round($normalized['x']),'y'=>(int)round($normalized['y']),'width'=>(int)round($normalized['width']),'height'=>(int)round($normalized['height'])];
                continue;
            }

            if (!$this->isPhotoFrameNode($xp, $node)) continue;
            $frame = ['type'=>'photo','source_object'=>$node->localName,'source_object_id'=>$node->getAttribute('Self'),'x'=>(int)round($normalized['x']),'y'=>(int)round($normalized['y']),'width'=>(int)round($normalized['width']),'height'=>(int)round($normalized['height']),'rotation'=>0,'polygon_points'=>null,'meta'=>['has_image_child'=>$hasImageChild,'applied_object_style'=>$node->getAttribute('AppliedObjectStyle'),'page_mapping_confidence'=>$conf]];
            if ($node->localName === 'Polygon') {
                $frame['polygon_points'] = $this->normalizePointsToPage($geometry['points'], $geometry['transform'], $page, $schemaW, $schemaH);
            }
            $pages[$pageNumber]['frames'][] = $frame;
            $stats['accepted']++;
        }
        return ['pages'=>array_values($pages), 'debug'=>['spread'=>basename($spreadFile), 'pages_detected'=>count($spreadPages)]];
    }

    private function extractInnerSpreadNode(DOMXPath $xp): ?DOMElement { foreach ($xp->query('//*[local-name()="Spread"]') ?: [] as $n) if ($n instanceof DOMElement && $n->hasAttribute('PageCount')) return $n; return null; }
    private function extractSpreadPages(DOMXPath $xp, DOMElement $spreadNode): array { $out=[]; foreach($xp->query('.//*[local-name()="Page"]',$spreadNode) ?: [] as $p){ if(!$p instanceof DOMElement) continue; $geo=$this->parseBoundsFromGeometricAndTransform($p->getAttribute('GeometricBounds'), $this->parseTransform($p->getAttribute('ItemTransform'))); if(!$geo) continue; $out[]=['page_number'=>(int)$p->getAttribute('Name'),'x1'=>$geo['minX'],'y1'=>$geo['minY'],'x2'=>$geo['maxX'],'y2'=>$geo['maxY']]; } return $out; }
    private function extractObjectGeometry(DOMXPath $xp, DOMElement $node): ?array { $transform=$this->parseTransform($node->getAttribute('ItemTransform')); $points=[]; foreach($xp->query('.//*[local-name()="PathPointType"]',$node) ?: [] as $pp){ if(!$pp instanceof DOMElement) continue; $anchor=trim($pp->getAttribute('Anchor')); $v=preg_split('/\s+/', $anchor); if(count($v)<2) continue; $points[]=['x'=>(float)$v[0],'y'=>(float)$v[1]]; } if(empty($points)){ $geo=$this->parseBoundsFromGeometricAndTransform($node->getAttribute('GeometricBounds'), $transform); if(!$geo) return null; return ['bounds'=>$geo,'points'=>[],'transform'=>$transform]; } $tp=array_map(fn($p)=>$this->applyTransform($p['x'],$p['y'],$transform), $points); return ['bounds'=>$this->boundsFromPoints($tp),'points'=>$points,'transform'=>$transform]; }
    private function parseTransform(string $raw): array { $p=preg_split('/\s+/', trim($raw)); return ['a'=>(float)($p[0]??1),'b'=>(float)($p[1]??0),'c'=>(float)($p[2]??0),'d'=>(float)($p[3]??1),'tx'=>(float)($p[4]??0),'ty'=>(float)($p[5]??0)]; }
    private function applyTransform(float $x,float $y,array $t): array { return ['x'=>$t['a']*$x+$t['c']*$y+$t['tx'],'y'=>$t['b']*$x+$t['d']*$y+$t['ty']]; }
    private function boundsFromPoints(array $pts): array { $xs=array_column($pts,'x'); $ys=array_column($pts,'y'); return ['minX'=>min($xs),'minY'=>min($ys),'maxX'=>max($xs),'maxY'=>max($ys)]; }
    private function parseBoundsFromGeometricAndTransform(string $gbRaw, array $t): ?array { $gb=preg_split('/\s+/', trim($gbRaw)); if(count($gb)!==4) return null; $y1=(float)$gb[0];$x1=(float)$gb[1];$y2=(float)$gb[2];$x2=(float)$gb[3]; $corners=[[$x1,$y1],[$x2,$y1],[$x2,$y2],[$x1,$y2]]; $pts=array_map(fn($c)=>$this->applyTransform($c[0],$c[1],$t),$corners); return $this->boundsFromPoints($pts); }
    private function mapBoundsToPage(array $obj, array $pages, int $schemaW, int $schemaH, bool $allow): array { $best=null; $bestArea=0.0; foreach($pages as $p){ $ix=max(0,min($obj['maxX'],$p['x2'])-max($obj['minX'],$p['x1'])); $iy=max(0,min($obj['maxY'],$p['y2'])-max($obj['minY'],$p['y1'])); $a=$ix*$iy; if($a>$bestArea){$bestArea=$a;$best=$p;}} if(!$best || $bestArea<=0) return [null,'low',null,null]; $scaleX=$schemaW/max(1,($best['x2']-$best['x1']));$scaleY=$schemaH/max(1,($best['y2']-$best['y1'])); $x=($obj['minX']-$best['x1'])*$scaleX; $y=($obj['minY']-$best['y1'])*$scaleY; $w=($obj['maxX']-$obj['minX'])*$scaleX; $h=($obj['maxY']-$obj['minY'])*$scaleY; if(!$allow){$x=max(0,$x);$y=max(0,$y);} if($w<=1||$h<=1)return [null,'low',$best['page_number'],$best]; return [['x'=>$x,'y'=>$y,'width'=>$w,'height'=>$h],'high',$best['page_number'],$best]; }
    private function normalizePointsToPage(array $points, array $t, array $page, int $schemaW, int $schemaH): array { $scaleX=$schemaW/max(1,($page['x2']-$page['x1'])); $scaleY=$schemaH/max(1,($page['y2']-$page['y1'])); $out=[]; foreach($points as $pt){ $abs=$this->applyTransform($pt['x'],$pt['y'],$t); $out[]=['x'=>(int)round(($abs['x']-$page['x1'])*$scaleX),'y'=>(int)round(($abs['y']-$page['y1'])*$scaleY)]; } return $out; }
    private function isPhotoFrameNode(DOMXPath $xp, DOMElement $n): bool { return in_array($n->localName,['Rectangle','Polygon','Oval'],true) && $this->hasChildTag($xp,$n,'Image'); }
    private function hasChildTag(DOMXPath $xp, DOMElement $node, string $tag): bool { return ($xp->query('.//*[local-name()="'.$tag.'"]', $node)?->length ?? 0) > 0; }

    private function buildStoryMap(array $storyFiles): array { $map=[]; foreach($storyFiles as $storyFile){ $dom=new DOMDocument();$dom->load($storyFile);$xp=new DOMXPath($dom);$story=$xp->query('//*[local-name()="Story"]')->item(0); if(!$story instanceof DOMElement) continue; $id=$story->getAttribute('Self'); if($id==='') continue; $parts=[]; foreach($xp->query('.//*[local-name()="Content"]',$story) ?: [] as $c) $parts[]=trim((string)$c->textContent); $map[$id]=['text'=>trim(implode(' ',array_filter($parts)))]; } return $map; }
    private function readDesignMapReferences(string $tmpDir): array { $f=$tmpDir.'/designmap.xml'; if(!is_file($f)) return ['found'=>false,'spreads'=>[],'stories'=>[],'resources'=>[]]; $xml=simplexml_load_file($f); if(!$xml instanceof SimpleXMLElement) return ['found'=>false,'spreads'=>[],'stories'=>[],'resources'=>[]]; $all=$xml->xpath('//@src') ?: []; $r=['spreads'=>[],'stories'=>[],'resources'=>[]]; foreach($all as $src){$p=trim((string)$src); if(Str::startsWith($p,'Spreads/'))$r['spreads'][]=$p; if(Str::startsWith($p,'Stories/'))$r['stories'][]=$p;} return ['found'=>true]+$r; }
    private function resolveFiles(string $tmpDir, array $relativeFiles, string $fallbackGlob): array { $paths=[]; foreach($relativeFiles as $rel){$full=$tmpDir.'/'.ltrim($rel,'/'); if(is_file($full))$paths[]=$full;} if(empty($paths))$paths=glob($tmpDir.'/'.$fallbackGlob) ?: []; natsort($paths); return array_values($paths); }
    private function resolvePageBackgroundUrl(PhotobookContributorDesign $design, int $pageNumber): ?string { $stored=$design->page_previews; if(is_array($stored)&&isset($stored[$pageNumber])) return asset('storage/'.ltrim((string)$stored[$pageNumber],'/')); return null; }
    private function withExtractedIdml(PhotobookContributorDesign $design, callable $callback): mixed { $relativePath=$this->normalizePublicPath($design->package_idml_file ?: $design->idml_file); if(empty($relativePath)||!Storage::disk('public')->exists($relativePath)) throw new RuntimeException('File IDML tidak ditemukan di storage public.'); $realPath=Storage::disk('public')->path($relativePath); $tmpBaseDir=storage_path('app/tmp/photobook/idml'); if(!is_dir($tmpBaseDir)&&!mkdir($tmpBaseDir,0775,true)&&!is_dir($tmpBaseDir)) throw new RuntimeException("Gagal membuat folder temporary IDML: {$tmpBaseDir}"); $tmpDir=$tmpBaseDir.'/design-'.$design->id.'-'.uniqid('', true); if(!mkdir($tmpDir,0775,true)&&!is_dir($tmpDir)) throw new RuntimeException('Gagal membuat direktori temporary untuk parser IDML.'); try{$this->extractZip($realPath,$tmpDir); return $callback($tmpDir,$relativePath);} finally{$this->deleteDirectory($tmpDir);} }
    private function extractZip(string $idmlPath, string $targetDir): void { $zip=new ZipArchive(); if($zip->open($idmlPath)!==true) throw new RuntimeException('File IDML tidak valid atau corrupt.'); $zip->extractTo($targetDir); $zip->close(); }
    private function resolvePageDimensions(PhotobookContributorDesign $design, string $tmpDir): array { $size=strtoupper((string)($design->size ?? '')); if (str_contains($size,'10X10')) return [2000,2000]; if (str_contains($size,'30X20')) return [3000,2000]; return [2000,3000]; }
    private function normalizePublicPath(?string $path): ?string { if(empty($path)) return null; $n=trim($path); $n=preg_replace('#^https?://[^/]+/#','',$n); $n=preg_replace('#^/?public/storage/#','',$n); $n=preg_replace('#^/?storage/app/public/#','',$n); $n=preg_replace('#^/?storage/#','',$n); return ltrim((string)$n,'/'); }
    private function deleteDirectory(string $directory): void { if(!\is_dir($directory)) return; foreach(scandir($directory) ?: [] as $item){ if(in_array($item,['.','..'],true)) continue; $path=$directory.'/'.$item; \is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);} @rmdir($directory); }
}
