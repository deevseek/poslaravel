<?php

namespace App\Services\PhotoBook;

use App\Models\PhotobookContributorDesign;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class IdmlLayoutParserService
{
    public function parseToSchema(PhotobookContributorDesign $design, ?string $absoluteIdmlPath = null, array $pagePreviews = [], array $options = []): array
    {
        $debug = (bool) ($options['debug'] ?? false);
        $allowOut = (bool) ($options['allow_out_of_bounds'] ?? false);

        return $this->withExtractedIdml($design, $absoluteIdmlPath, function (string $tmpDir, string $relativePath) use ($design, $pagePreviews, $debug, $allowOut) {
            $refs = $this->readDesignMapReferences($tmpDir);
            $spreadFiles = $this->resolveFiles($tmpDir, $refs['spreads'] ?? [], 'Spreads/*.xml');
            $storyFiles = $this->resolveFiles($tmpDir, $refs['stories'] ?? [], 'Stories/*.xml');
            $storyMapData = $this->buildStoryMap($storyFiles);
            $storyMap = $storyMapData['map'];
            [$cw, $ch] = $this->resolveCanvasSizeFromDesignSize($design->size ?? null);

            $stats = [
                'containers' => ['Rectangle' => 0, 'Polygon' => 0, 'Oval' => 0, 'objects_with_image' => 0, 'accepted' => 0, 'rejected' => []],
                'text' => ['raw' => 0, 'with_content' => 0, 'accepted' => 0, 'rejected' => []],
                'abnormal_objects' => [],
                'abnormal_text_frames' => [],
                'pages_from_idml' => [],
            ];
            $debugSpreads = [];
            $pagesByNumber = [];

            foreach ($spreadFiles as $spreadFile) {
                $parsed = $this->parseSpread($spreadFile, $cw, $ch, $storyMap, $allowOut, $stats);
                $debugSpreads[] = $parsed['debug'];
                foreach ($parsed['pages'] as $page) {
                    $n = (int) $page['page_number'];
                    $pagesByNumber[$n] ??= ['page_number' => $n, 'frames' => [], 'texts' => []];
                    $pagesByNumber[$n]['frames'] = array_merge($pagesByNumber[$n]['frames'], $page['frames']);
                    $pagesByNumber[$n]['texts'] = array_merge($pagesByNumber[$n]['texts'], $page['texts']);
                }
            }

            $previewCount = count($pagePreviews ?: (array) $design->page_previews);
            $idmlPagesCount = count($pagesByNumber);
            $finalCount = max($previewCount, $idmlPagesCount);
            for ($i = 1; $i <= $finalCount; $i++) {
                $pagesByNumber[$i] ??= ['page_number' => $i, 'frames' => [], 'texts' => []];
            }
            ksort($pagesByNumber);

            $pages = [];
            foreach ($pagesByNumber as $num => $page) {
                $preview = $pagePreviews[$num] ?? ($design->page_previews[$num] ?? null);
                $bg = $preview ? asset('storage/'.ltrim((string) $preview, '/')) : null;
                $pages[] = ['page_number' => $num, 'background_url' => $bg, 'preview_url' => $bg, 'background_missing' => empty($bg), 'frames' => $page['frames'], 'texts' => $page['texts']];
            }

            return [
                'version' => '1.0', 'source' => 'idml_package', 'parser' => 'IdmlZipLayoutParserService', 'page_width' => $cw, 'page_height' => $ch, 'pages' => $pages,
                'meta' => [
                    'idml_file' => $relativePath, 'generated_at' => now()->toDateTimeString(), 'spreads_detected' => count($spreadFiles),
                    'inner_spreads_detected' => count($debugSpreads),
                    'inner_spreads_with_pagecount' => count(array_filter($debugSpreads, fn ($s) => !empty($s['page_count_attr']))),
                    'pages_detected_from_idml' => $idmlPagesCount,
                    'preview_pages_count' => $previewCount,
                    'final_pages_count' => count($pages),
                    'pages_detected' => count($pages),
                    'stories_detected' => count($storyFiles),
                    'stories_with_content' => $storyMapData['stories_with_content'],
                    'graphic_containers_scanned' => $stats['containers'],
                    'raw_text_frames_scanned' => $stats['text']['raw'],
                    'text_frames_with_content' => $stats['text']['with_content'],
                    'text_frames_accepted' => $stats['text']['accepted'],
                    'text_frames_accepted_final' => $stats['text']['accepted'],
                    'rejected_text_frames' => $stats['text']['rejected'],
                    'photo_frames_accepted' => $stats['containers']['accepted'],
                    'abnormal_text_frames' => $stats['abnormal_text_frames'],
                    'abnormal_objects' => $stats['abnormal_objects'],
                    'spread_debug' => $debug ? $debugSpreads : null,
                    'story_debug' => $debug ? $storyMapData['debug'] : null,
                    'photo_frames_detected' => $stats['containers']['accepted'],
                    'text_frames_detected' => $stats['text']['accepted'],
                ],
            ];
        });
    }

    public function debugIdml(PhotobookContributorDesign $design, bool $debug = true): array { $schema = $this->parseToSchema($design, null, [], ['debug' => $debug, 'allow_out_of_bounds' => true]); return ['idml_zip_valid' => true, 'schema' => $schema] + ($schema['meta'] ?? []); }

    private function parseSpread(string $spreadFile, int $cw, int $ch, array $storyMap, bool $allowOut, array &$stats): array
    {
        $dom = new DOMDocument(); $dom->load($spreadFile); $xp = new DOMXPath($dom);
        $spreadNodes = $xp->query('//*[local-name()="Spread"]') ?: [];
        $best = null; $bestScore = -1; $wrapper = false;
        foreach ($spreadNodes as $s) {
            if (!$s instanceof DOMElement) continue;
            $pages = (int) ($xp->query('./*[local-name()="Page"]', $s)?->length ?? 0);
            $objects = (int) ($xp->query('.//*[local-name()="Rectangle" or local-name()="Polygon" or local-name()="Oval" or local-name()="TextFrame"]', $s)?->length ?? 0);
            $hasPageCount = $s->hasAttribute('PageCount') ? 1 : 0;
            $score = ($pages > 0 ? 1000 : 0) + ($objects > 0 ? 100 : 0) + ($hasPageCount * 10);
            if ($score > $bestScore) { $bestScore = $score; $best = $s; $wrapper = ($pages === 0 && $objects === 0); }
        }
        if (!$best instanceof DOMElement) return ['pages' => [], 'debug' => ['spread_file' => basename($spreadFile), 'error' => 'inner_spread_missing']];

        $pageBounds = [];
        foreach (($xp->query('./*[local-name()="Page"]', $best) ?: []) as $p) {
            if (!$p instanceof DOMElement) continue;
            $b = $this->boundsFromGeometric($p->getAttribute('GeometricBounds'), $this->parseTransform($p->getAttribute('ItemTransform')));
            if (!$b) continue;
            $num = (int) $p->getAttribute('Name');
            $pageBounds[] = ['page_number' => $num, 'min_x' => $b['minX'], 'min_y' => $b['minY'], 'max_x' => $b['maxX'], 'max_y' => $b['maxY'], 'width' => $b['maxX'] - $b['minX'], 'height' => $b['maxY'] - $b['minY']];
            $stats['pages_from_idml'][$num] = true;
        }
        $pages = []; foreach ($pageBounds as $pb) $pages[$pb['page_number']] = ['page_number' => $pb['page_number'], 'frames' => [], 'texts' => []];

        $nodes = $xp->query('.//*[local-name()="Rectangle" or local-name()="Polygon" or local-name()="Oval" or local-name()="TextFrame"]', $best);
        foreach ($nodes ?: [] as $node) {
            if (!$node instanceof DOMElement) continue;
            if (in_array($node->localName, ['Rectangle','Polygon','Oval'], true)) $stats['containers'][$node->localName]++;
            if ($node->localName === 'TextFrame') $stats['text']['raw']++;
            $obj = $this->objectBounds($xp, $node); if (!$obj) continue;
            $map = $this->mapBoundsToBestPage($obj['bounds'], $pageBounds);
            if (!$map) { if($node->localName==='TextFrame') $stats['text']['rejected'][]=['self'=>$node->getAttribute('Self'),'reason'=>'mapped_page_missing']; continue; }
            $rel=['minX'=>$obj['bounds']['minX']-$map['page']['min_x'],'minY'=>$obj['bounds']['minY']-$map['page']['min_y'],'maxX'=>$obj['bounds']['maxX']-$map['page']['min_x'],'maxY'=>$obj['bounds']['maxY']-$map['page']['min_y']];
            $scaled=$this->scaleBoundsToCanvas($rel,$map['page'],$cw,$ch);
            $abnormal = $scaled['x'] < -10 || $scaled['y'] < -10 || $scaled['width'] <= 0 || $scaled['height'] <= 0;

            if ($node->localName === 'TextFrame') {
                $storyId=(string)$node->getAttribute('ParentStory'); $story=$storyMap[$storyId] ?? null;
                if($storyId==='' || !$story || trim((string)($story['text']??''))==='') { $stats['text']['rejected'][]=['self'=>$node->getAttribute('Self'),'parent_story'=>$storyId,'reason'=>!$story?'story_missing':'empty_text']; continue; }
                $stats['text']['with_content']++;
                if ($abnormal) {
                    $stats['abnormal_text_frames'][] = ['spread_file'=>basename($spreadFile),'text_frame_self'=>$node->getAttribute('Self'),'parent_story'=>$storyId,'text_preview'=>mb_substr(trim((string)($story['text'] ?? '')), 0, 80),'raw_bounds_spread'=>$obj['bounds'],'page_candidates'=>$map['candidates'],'selected_page'=>$map['page']['page_number'],'relative_bounds'=>$rel,'scaled_canvas_bounds'=>$scaled,'abnormal_reason'=>'abnormal_negative_coordinate'];
                    $stats['text']['rejected'][]=['self'=>$node->getAttribute('Self'),'parent_story'=>$storyId,'text_preview'=>mb_substr(trim((string)($story['text'] ?? '')),0,80),'page'=>$map['page']['page_number'],'bounds'=>$scaled,'reason'=>'abnormal_negative_coordinate'];
                    if (!$allowOut) { continue; }
                    continue;
                }
                $stats['text']['accepted']++;
                $pages[$map['page']['page_number']]['texts'][]=['id'=>'idml_text_'.($storyId !== '' ? $storyId : $node->getAttribute('Self')),'type'=>'text','page_number'=>$map['page']['page_number'],'x'=>(int)round($scaled['x']),'y'=>(int)round($scaled['y']),'width'=>(int)round($scaled['width']),'height'=>(int)round($scaled['height']),'rotation'=>0,'text'=>$story['text'],'editable'=>true,'source_story'=>$storyId,'source_object_id'=>$node->getAttribute('Self'),'source_object'=>'TextFrame','style'=>$story['style'] ?? [],'meta'=>['spread_file'=>basename($spreadFile),'raw_bounds'=>$obj['bounds'],'mapped_page'=>$map['page']['page_number'],'raw_path_points'=>$obj['points'],'abnormal'=>$abnormal,'page_candidates'=>$map['candidates']]];
                continue;
            }

            $hasImage = $this->hasChildTag($xp, $node, 'Image'); if($hasImage) $stats['containers']['objects_with_image']++;
            $photoEval = $this->evaluatePhotoFrameCandidate($xp, $node, $obj, $map, $pageBounds);
            if(!$photoEval['accepted']) {
                $stats['containers']['rejected'][] = array_merge(['spread_file'=>basename($spreadFile),'object_self'=>$node->getAttribute('Self'),'object_type'=>$node->localName,'has_image_child'=>$hasImage], $photoEval['debug']);
                continue;
            }
            if($abnormal && !$allowOut){ $stats['abnormal_objects'][]=['spread_file'=>basename($spreadFile),'object_self'=>$node->getAttribute('Self'),'object_type'=>$node->localName,'canvas_bounds'=>$scaled]; continue; }
            $stats['containers']['accepted']++;
            $pages[$map['page']['page_number']]['frames'][]=['id'=>'idml_frame_'.$node->getAttribute('Self'),'type'=>'photo','page_number'=>$map['page']['page_number'],'x'=>(int)round($scaled['x']),'y'=>(int)round($scaled['y']),'width'=>(int)round($scaled['width']),'height'=>(int)round($scaled['height']),'rotation'=>0,'source_object'=>$node->localName,'source_object_id'=>$node->getAttribute('Self'),'placeholder'=>'Foto','polygon_points'=>$this->polygonPoints($obj['points'],$map['page'],$obj['transform'],$cw,$ch),'meta'=>['has_image_child'=>$hasImage,'spread_file'=>basename($spreadFile),'raw_bounds'=>$obj['bounds'],'mapped_page'=>$map['page']['page_number']]];
        }

        return ['pages'=>array_values($pages),'debug'=>['spread_file'=>basename($spreadFile),'wrapper_detected'=>$wrapper,'spread_self'=>$best->getAttribute('Self'),'page_count_attr'=>$best->getAttribute('PageCount'),'child_pages_count'=>count($pageBounds),'rectangle_count'=>$stats['containers']['Rectangle'],'polygon_count'=>$stats['containers']['Polygon'],'oval_count'=>$stats['containers']['Oval'],'text_frame_count'=>$stats['text']['raw']]];
    }

    private function buildStoryMap(array $storyFiles): array { $out=[];$dbg=[];$with=0; foreach($storyFiles as $f){$d=new DOMDocument();$d->load($f);$x=new DOMXPath($d); foreach(($x->query('//*[local-name()="Story"]')?:[]) as $s){ if(!$s instanceof DOMElement) continue; $id=$s->getAttribute('Self'); if($id==='') continue; $parts=[]; $count=0; foreach(($x->query('.//*[local-name()="Content" or local-name()="Br"]',$s)?:[]) as $n){ if(!$n instanceof DOMElement) continue; if($n->localName==='Br'){ $parts[]="\n"; continue; } $parts[]=$n->textContent; $count++; } $text=trim(preg_replace("/\n{3,}/", "\n\n", implode('', $parts))); if($text!=='') $with++; $styleNode=$x->query('.//*[local-name()="CharacterStyleRange"]',$s)->item(0); $out[$id]=['text'=>$text,'style'=>['font_family'=>$styleNode instanceof DOMElement ? (string)$styleNode->getAttribute('AppliedFont') : null,'font_style'=>$styleNode instanceof DOMElement ? (string)$styleNode->getAttribute('FontStyle') : null,'font_size'=>$styleNode instanceof DOMElement ? (float)$styleNode->getAttribute('PointSize') : null,'color'=>$styleNode instanceof DOMElement ? (string)$styleNode->getAttribute('FillColor') : null],'raw_content_count'=>$count,'file'=>basename($f)]; if($count===0){$dbg[]=['story'=>$id,'file'=>basename($f),'raw_content_count'=>0,'raw_snippet'=>substr(preg_replace('/\s+/', ' ', $d->saveXML($s) ?: ''),0,160)];}} } return ['map'=>$out,'stories_with_content'=>$with,'debug'=>$dbg]; }
    private function readDesignMapReferences(string $tmpDir): array { $f=$tmpDir.'/designmap.xml'; if(!is_file($f)) return ['spreads'=>[],'stories'=>[]]; $xml=simplexml_load_file($f); if(!$xml instanceof SimpleXMLElement) return ['spreads'=>[],'stories'=>[]]; $all=$xml->xpath('//@src') ?: []; $r=['spreads'=>[],'stories'=>[]]; foreach($all as $src){$p=trim((string)$src); if(Str::startsWith($p,'Spreads/'))$r['spreads'][]=$p; if(Str::startsWith($p,'Stories/'))$r['stories'][]=$p;} return $r; }
    private function objectBounds(DOMXPath $xp, DOMElement $node): ?array { $t=$this->parseTransform($node->getAttribute('ItemTransform')); $raw=[]; foreach(($xp->query('.//*[local-name()="PathPointType"]',$node) ?: []) as $pp){ if(!$pp instanceof DOMElement) continue; $a=trim($pp->getAttribute('Anchor')); $v=preg_split('/\s+/', $a); if(count($v)<2) continue; $raw[]=['x'=>(float)$v[0],'y'=>(float)$v[1]]; } if(empty($raw)){ $b=$this->boundsFromGeometric($node->getAttribute('GeometricBounds'), $t); return $b ? ['bounds'=>$b,'points'=>[],'transform'=>$t] : null; } $abs=[]; foreach($raw as $p) $abs[]=$this->transformPoint($p['x'],$p['y'],$t); return ['bounds'=>$this->boundsFromPoints($abs),'points'=>$raw,'transform'=>$t]; }
    private function boundsFromGeometric(string $gb, array $t): ?array { $p=preg_split('/\s+/', trim($gb)); if(count($p)!==4) return null; $y1=(float)$p[0];$x1=(float)$p[1];$y2=(float)$p[2];$x2=(float)$p[3]; $pts=[[$x1,$y1],[$x2,$y1],[$x2,$y2],[$x1,$y2]]; $a=[]; foreach($pts as $pt) $a[]=$this->transformPoint($pt[0],$pt[1],$t); return $this->boundsFromPoints($a); }
    private function parseTransform(?string $transform): array { $p=preg_split('/\s+/', trim((string)$transform)); return ['a'=>(float)($p[0]??1),'b'=>(float)($p[1]??0),'c'=>(float)($p[2]??0),'d'=>(float)($p[3]??1),'tx'=>(float)($p[4]??0),'ty'=>(float)($p[5]??0)]; }
    private function transformPoint(float $x, float $y, array $m): array { return ['x'=>$m['a']*$x + $m['c']*$y + $m['tx'], 'y'=>$m['b']*$x + $m['d']*$y + $m['ty']]; }
    private function boundsFromPoints(array $points): array { $xs=array_column($points,'x'); $ys=array_column($points,'y'); return ['minX'=>min($xs),'minY'=>min($ys),'maxX'=>max($xs),'maxY'=>max($ys)]; }
    private function intersectionArea(array $a, array $b): float { $ix=max(0,min($a['maxX'],$b['max_x'])-max($a['minX'],$b['min_x'])); $iy=max(0,min($a['maxY'],$b['max_y'])-max($a['minY'],$b['min_y'])); return $ix*$iy; }
    private function mapBoundsToBestPage(array $obj, array $pages): ?array { $best=null; $area=0; $c=[]; foreach($pages as $p){ $a=$this->intersectionArea($obj,$p); $c[]=['page_number'=>$p['page_number'],'page_min_x'=>$p['min_x'],'page_min_y'=>$p['min_y'],'page_max_x'=>$p['max_x'],'page_max_y'=>$p['max_y'],'intersection_area'=>$a]; if($a>$area){$area=$a;$best=$p;} } return $best?['page'=>$best,'intersection'=>$area,'candidates'=>$c]:null; }
    private function scaleBoundsToCanvas(array $relativeBounds, array $pageBounds, int $canvasWidth, int $canvasHeight): array { $sx=$canvasWidth/max(1,$pageBounds['width']); $sy=$canvasHeight/max(1,$pageBounds['height']); return ['x'=>$relativeBounds['minX']*$sx,'y'=>$relativeBounds['minY']*$sy,'width'=>($relativeBounds['maxX']-$relativeBounds['minX'])*$sx,'height'=>($relativeBounds['maxY']-$relativeBounds['minY'])*$sy]; }
    private function polygonPoints(array $points, array $pageBounds, array $t, int $cw, int $ch): ?array { if(empty($points)) return null; $sx=$cw/max(1,$pageBounds['width']); $sy=$ch/max(1,$pageBounds['height']); $out=[]; foreach($points as $pt){$abs=$this->transformPoint($pt['x'],$pt['y'],$t); $out[]=['x'=>(int)round(($abs['x']-$pageBounds['min_x'])*$sx),'y'=>(int)round(($abs['y']-$pageBounds['min_y'])*$sy)];} return $out; }
    private function evaluatePhotoFrameCandidate(DOMXPath $xp, DOMElement $node, array $obj, array $map, array $pageBounds): array
    {
        $keywords = ['photo','foto','image','picture','placeholder','frame'];
        $style = strtolower((string) $node->getAttribute('AppliedObjectStyle'));
        $label = strtolower(trim((string) $node->getAttribute('Label').' '.(string) $node->getAttribute('Name').' '.(string) $node->getAttribute('ScriptLabel')));
        $hasImage = $this->hasChildTag($xp, $node, 'Image');
        $hasStory = $node->hasAttribute('ParentStory') && trim((string) $node->getAttribute('ParentStory')) !== '';
        $w = max(0.0, $obj['bounds']['maxX'] - $obj['bounds']['minX']);
        $h = max(0.0, $obj['bounds']['maxY'] - $obj['bounds']['minY']);
        $page = $map['page'];
        $pageW = max(1.0, $page['width']); $pageH = max(1.0, $page['height']);
        $isBg = $w >= ($pageW * 0.95) && $h >= ($pageH * 0.95);
        $isTiny = $w < ($pageW * 0.05) || $h < ($pageH * 0.05);
        $keywordMatch = Str::contains($style, $keywords) || Str::contains($label, $keywords);
        $largeEnough = ($w * $h) >= (($pageW * $pageH) * 0.02);
        $accepted = $hasImage || ($keywordMatch && !$isTiny) || ($largeEnough && !$hasStory && !$isBg && !$isTiny);
        $reason = $accepted ? null : ($hasStory ? 'has_parent_story' : ($isBg ? 'background_full_page' : ($isTiny ? 'decorative_too_small' : 'no_photo_signal')));
        return ['accepted'=>$accepted,'debug'=>['applied_object_style'=>$style,'label'=>$label,'bounds'=>$obj['bounds'],'mapped_page'=>$map['page']['page_number'],'width'=>$w,'height'=>$h,'rejection_reason'=>$reason]];
    }
    private function hasChildTag(DOMXPath $xp, DOMElement $node, string $tag): bool { return ($xp->query('.//*[local-name()="'.$tag.'"]',$node)?->length ?? 0) > 0; }
    private function resolveCanvasSizeFromDesignSize(?string $size): array { $s=strtoupper((string)$size); if(str_contains($s,'10X10')||str_contains($s,'20X20')) return [2000,2000]; if(str_contains($s,'20X30')) return [2000,3000]; if(str_contains($s,'30X20')) return [3000,2000]; return [2000,2000]; }
    private function withExtractedIdml(PhotobookContributorDesign $design, ?string $absoluteIdmlPath, callable $callback): mixed { $relativePath=$this->normalizePublicPath($design->package_idml_file ?: $design->idml_file); $realPath=$absoluteIdmlPath ?: ($relativePath ? Storage::disk('public')->path($relativePath) : null); if(!$realPath || !is_file($realPath)) throw new RuntimeException('File IDML tidak ditemukan di storage public.'); $tmpBase=storage_path('app/tmp/photobook/idml'); if(!is_dir($tmpBase)) mkdir($tmpBase,0775,true); $tmpDir=$tmpBase.'/design-'.$design->id.'-'.uniqid('',true); mkdir($tmpDir,0775,true); try{$zip=new ZipArchive(); if($zip->open($realPath)!==true) throw new RuntimeException('File IDML tidak valid atau corrupt'); $zip->extractTo($tmpDir); $zip->close(); return $callback($tmpDir,$relativePath ?: basename($realPath)); } finally { $this->deleteDirectory($tmpDir);} }
    private function resolveFiles(string $tmpDir, array $relativeFiles, string $fallbackGlob): array { $paths=[]; foreach($relativeFiles as $r){$f=$tmpDir.'/'.ltrim($r,'/'); if(is_file($f))$paths[]=$f;} if(empty($paths)) $paths=glob($tmpDir.'/'.$fallbackGlob) ?: []; natsort($paths); return array_values($paths); }
    private function normalizePublicPath(?string $path): ?string { if(empty($path)) return null; $n=trim($path); $n=preg_replace('#^https?://[^/]+/#','',$n); $n=preg_replace('#^/?public/storage/#','',$n); $n=preg_replace('#^/?storage/app/public/#','',$n); $n=preg_replace('#^/?storage/#','',$n); return ltrim((string)$n,'/'); }
    private function deleteDirectory(string $directory): void { if(!is_dir($directory)) return; foreach(scandir($directory) ?: [] as $i){ if(in_array($i,['.','..'],true)) continue; $p=$directory.'/'.$i; is_dir($p)?$this->deleteDirectory($p):@unlink($p);} @rmdir($directory); }
}
