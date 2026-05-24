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
    public function parseToSchema(PhotobookContributorDesign $design, ?string $absoluteIdmlPath = null, array $pagePreviews = [], array $options = []): array
    {
        $debug = (bool) ($options['debug'] ?? false);
        $allowOut = (bool) ($options['allow_out_of_bounds'] ?? false);

        return $this->withExtractedIdml($design, $absoluteIdmlPath, function (string $tmpDir, string $relativePath) use ($design, $pagePreviews, $debug, $allowOut, $options) {
            $refs = $this->readDesignMapReferences($tmpDir);
            $this->logMasterDebug($debug, 'IDML MASTER DEBUG refs', [
                'master_spreads_refs' => $refs['master_spreads'] ?? [],
                'spreads_refs' => $refs['spreads'] ?? [],
            ]);
            $spreadFiles = $this->resolveFiles($tmpDir, $refs['spreads'] ?? [], 'Spreads/*.xml');
            $masterSpreadFiles = $this->resolveFiles($tmpDir, $refs['master_spreads'] ?? [], 'MasterSpreads/*.xml');
            $this->logMasterDebug($debug, 'IDML MASTER DEBUG files', [
                'master_spread_files' => $masterSpreadFiles,
                'spread_files' => $spreadFiles,
            ]);
            $storyFiles = $this->resolveFiles($tmpDir, $refs['stories'] ?? [], 'Stories/*.xml');
            [$defaultW, $defaultH] = $this->resolveCanvasSizeFromDesignSize($design->size ?? null);
            $cw = max(1, (int) ($options['target_page_width'] ?? $defaultW));
            $ch = max(1, (int) ($options['target_page_height'] ?? $defaultH));
            $resourceMaps = $this->buildResourceMaps($tmpDir);
            $storyMapData = $this->buildStoryMap($storyFiles, $resourceMaps, $cw, $ch, $debug);
            $storyMap = $storyMapData['map'];

            $stats = [
                'containers' => ['Rectangle' => 0, 'Polygon' => 0, 'Oval' => 0, 'objects_with_image' => 0, 'accepted' => 0, 'rejected' => []],
                'text' => ['raw' => 0, 'with_content' => 0, 'accepted' => 0, 'rejected' => []],
                'abnormal_objects' => [],
                'abnormal_text_frames' => [],
                'text_frame_debug' => [],
                'accepted_story_ids' => [],
                'pages_from_idml' => [],
            ];
            $debugSpreads = [];
            $pagesByNumber = [];

            $appliedMasterDebug = [];
            $appliedMastersByPage = $this->readAppliedMasterMap($spreadFiles, $appliedMasterDebug);
            $this->logMasterDebug($debug, 'IDML MASTER DEBUG applied map', [
                'appliedMastersByPage' => $appliedMastersByPage,
                'appliedMasterDebug' => $appliedMasterDebug,
            ]);
            $masterSpreadCatalog = $this->buildMasterSpreadCatalog($masterSpreadFiles, $storyMap, $resourceMaps, $cw, $ch, $stats, $tmpDir, $design, $debugSpreads, $debug);
            $this->logMasterDebug($debug, 'IDML MASTER DEBUG catalog', [
                'entries_count' => count($masterSpreadCatalog['entries'] ?? []),
                'debug' => $masterSpreadCatalog['debug'] ?? null,
            ]);
            $masterAliases = $this->buildMasterAliasMap($masterSpreadCatalog, $refs, $tmpDir);
            if ($debug) {
                foreach (($masterSpreadCatalog['entries'] ?? []) as $entry) {
                    Log::debug('IDML master spread parsed', [
                        'master_spread_self' => $entry['master_spread_self'] ?? null,
                        'master_spread_name' => $entry['master_spread_name'] ?? null,
                        'master_page_self' => $entry['master_page_self'] ?? null,
                    ]);
                }
            }

            foreach ($spreadFiles as $spreadFile) {
                $parsed = $this->parseSpread($spreadFile, $cw, $ch, $storyMap, $resourceMaps, $allowOut, $stats, false, null, $tmpDir, $design);
                $debugSpreads[] = $parsed['debug'];
                foreach ($parsed['pages'] as $page) {
                    $n = (int) $page['page_number'];
                    $pagesByNumber[$n] ??= ['page_number' => $n, 'frames' => [], 'texts' => [], 'decorations' => []];
                    $pagesByNumber[$n]['frames'] = array_merge($pagesByNumber[$n]['frames'], $page['frames']);
                    $pagesByNumber[$n]['texts'] = array_merge($pagesByNumber[$n]['texts'], $page['texts']);
                    $pagesByNumber[$n]['decorations'] = array_merge($pagesByNumber[$n]['decorations'], $page['decorations'] ?? []);
                }
            }

            if ($debug) {
                Log::debug('IDML designmap master spread refs', ['master_spreads' => $refs['master_spreads'] ?? []]);
            }

            $masterApplyDebug = [];
            foreach ($appliedMastersByPage as $pageNum => $appliedMasterRef) {
                $pagesByNumber[$pageNum] ??= ['page_number' => $pageNum, 'frames' => [], 'texts' => [], 'decorations' => []];
                $regularPageMeta = $appliedMasterDebug[$pageNum] ?? [];
                $regularPageSide = $regularPageMeta['page_side'] ?? null;
                $matched = $this->resolveMatchedMasterPages($appliedMasterRef, $masterSpreadCatalog, $masterAliases, $regularPageSide);
                $this->logMasterDebug($debug, 'IDML MASTER DEBUG resolve page', [
                    'page_number' => $pageNum,
                    'applied_master_ref' => $appliedMasterRef,
                    'regular_page_meta' => $regularPageMeta,
                    'regular_page_side' => $regularPageSide,
                    'matched_count' => count($matched),
                    'matched' => array_map(fn ($m) => [
                        'master_spread_self' => $m['master_spread_self'] ?? null,
                        'master_page_self' => $m['master_page_self'] ?? null,
                        'master_page_name' => $m['master_page_name'] ?? null,
                        'texts_count' => count($m['texts'] ?? []),
                    ], $matched),
                ]);
                $appliedCount = 0;
                foreach ($matched as $master) {
                    foreach (($master['texts'] ?? []) as $t) {
                        $appliedCount++;
                        $text = $this->replacePageNumberVariable((string) ($t['text'] ?? ''), $pageNum);
                        if (trim($text) === '-  -' || str_contains($text, '{pageNumber}')) {
                            $text = str_replace('{pageNumber}', (string) $pageNum, $text);
                            if (trim($text) === '-  -') {
                                $text = '- '.$pageNum.' -';
                            }
                            $t['meta'] = array_merge((array) ($t['meta'] ?? []), [
                                'contains_page_number_marker' => true,
                            ]);
                        }
                        $masterObjectId = (string) ($t['source_object_id'] ?? '');
                        $safeMasterObjectId = $masterObjectId !== '' ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $masterObjectId) : 'unknown';
                        $t['id'] = 'idml_master_text_'.$safeMasterObjectId.'_p'.$pageNum;
                        $t['text'] = $text;
                        $t['content'] = $text;
                        $t['meta'] = array_merge((array) ($t['meta'] ?? []), [
                            'from_master_page' => true,
                            'master_spread_id' => $master['master_spread_self'] ?? null,
                            'master_page_self' => $master['master_page_self'] ?? null,
                            'master_object_id' => $t['source_object_id'] ?? null,
                            'source_story' => $t['source_story'] ?? null,
                            'applied_to_page_number' => $pageNum,
                            'applied_master_ref' => $appliedMasterRef,
                            'source_spread' => $master['source_spread'] ?? null,
                            'is_master_page_item' => true,
                        ]);
                        $pagesByNumber[$pageNum]['texts'][] = $t;
                        $this->logMasterDebug($debug, 'IDML MASTER DEBUG cloned text', [
                            'page_number' => $pageNum,
                            'id' => $t['id'] ?? null,
                            'content' => $t['content'] ?? null,
                            'source_story' => $t['source_story'] ?? null,
                            'source_object_id' => $t['source_object_id'] ?? null,
                            'meta' => $t['meta'] ?? null,
                        ]);
                    }
                }
                if ($debug) {
                    Log::debug('IDML master applied to page', [
                        'page_number' => $pageNum,
                        'applied_master' => $appliedMasterRef,
                        'master_side' => $regularPageSide,
                        'cloned_master_texts' => $appliedCount,
                    ]);
                }
                $masterApplyDebug[] = [
                    'page_number' => $pageNum,
                    'applied_master' => $appliedMasterRef,
                    'matched_master_pages' => array_map(fn ($m) => [
                        'master_spread_self' => $m['master_spread_self'] ?? null,
                        'master_page_self' => $m['master_page_self'] ?? null,
                        'master_page_name' => $m['master_page_name'] ?? null,
                    ], $matched),
                    'master_text_count_applied' => $appliedCount,
                ];
            }

            $previewCount = count($pagePreviews ?: (array) $design->page_previews);
            $idmlPagesCount = count($pagesByNumber);
            $finalCount = max($previewCount, $idmlPagesCount);
            for ($i = 1; $i <= $finalCount; $i++) {
                $pagesByNumber[$i] ??= ['page_number' => $i, 'frames' => [], 'texts' => [], 'decorations' => []];
            }
            ksort($pagesByNumber);

            $pages = [];
            foreach ($pagesByNumber as $num => $page) {
                $preview = $pagePreviews[$num] ?? ($design->page_previews[$num] ?? null);
                $bg = $preview ? asset('storage/'.ltrim((string) $preview, '/')) : null;
                $layers = $this->buildEditableLayers($page['texts'], $page['frames'], $page['decorations'] ?? []);
                $pageTextDebug = array_map(function (array $layer) use ($num) {
                    return [
                        'page_number' => $num,
                        'id' => $layer['id'] ?? null,
                        'content' => $layer['content'] ?? ($layer['text'] ?? null),
                        'text' => $layer['text'] ?? null,
                        'source_story' => $layer['source_story'] ?? null,
                        'source_object_id' => $layer['source_object_id'] ?? null,
                        'x' => $layer['x'] ?? null, 'y' => $layer['y'] ?? null,
                        'width' => $layer['width'] ?? null, 'height' => $layer['height'] ?? null,
                        'rotation' => $layer['rotation'] ?? null,
                        'meta' => [
                            'from_master_page' => data_get($layer, 'meta.from_master_page'),
                            'master_spread_id' => data_get($layer, 'meta.master_spread_id'),
                            'master_page_self' => data_get($layer, 'meta.master_page_self'),
                            'master_object_id' => data_get($layer, 'meta.master_object_id'),
                            'applied_to_page_number' => data_get($layer, 'meta.applied_to_page_number'),
                        ],
                    ];
                }, array_values(array_filter($layers, fn (array $l) => ($l['type'] ?? null) === 'text')));
                if ($debug) {
                    Log::debug('IDML page text layers debug', ['page_number' => $num, 'texts' => $pageTextDebug]);
                    $shapeDebug = array_values(array_map(function (array $layer) use ($num) {
                        return [
                            'page_number' => $num,
                            'id' => $layer['id'] ?? null,
                            'fill_color' => $layer['fill_color'] ?? null,
                            'stroke_color' => $layer['stroke_color'] ?? null,
                            'opacity' => $layer['opacity'] ?? 1,
                            'source_fill_color' => data_get($layer, 'meta.source_fill_color'),
                            'source_tint' => data_get($layer, 'meta.fill_tint'),
                        ];
                    }, array_values(array_filter($layers, fn (array $l) => ($l['type'] ?? null) === 'shape'))));
                    Log::debug('IDML sample shape color debug', ['page_number' => $num, 'shapes' => array_slice($shapeDebug, 0, 5)]);
                }
                $pages[] = ['page_number' => $num, 'width' => $cw, 'height' => $ch, 'orientation' => $cw >= $ch ? 'landscape' : 'portrait', 'unit' => 'px', 'background_url' => $bg, 'preview_url' => $bg, 'editor_background_url' => $bg, 'clean_background_url' => $bg, 'background_missing' => empty($bg), 'frames' => $page['frames'], 'texts' => $page['texts'], 'decorations' => $page['decorations'] ?? [], 'layers' => $layers];
            }

            return [
                'version' => '1.0', 'source' => 'idml_package', 'parser' => 'IdmlZipLayoutParserService', 'page_width' => $cw, 'page_height' => $ch, 'orientation' => $cw >= $ch ? 'landscape' : 'portrait', 'unit' => 'px', 'pages' => $pages,
                'meta' => [
                    'idml_file' => $relativePath, 'generated_at' => now()->toDateTimeString(), 'spreads_detected' => count($spreadFiles), 'master_spreads_detected' => count($masterSpreadFiles),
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
                    'text_frame_debug' => $debug ? $stats['text_frame_debug'] : null,
                    'applied_master_debug' => $debug ? $appliedMasterDebug : null,
                    'master_spread_debug' => $debug ? ($masterSpreadCatalog['debug'] ?? []) : null,
                    'master_alias_debug' => $debug ? $masterAliases : null,
                    'master_apply_debug' => $debug ? $masterApplyDebug : null,
                    'stories_with_content_no_accepted_text_frame' => $debug ? array_values(array_filter(array_map(function ($storyId, $story) use ($stats) {
                        $text = trim((string) ($story['text'] ?? ''));
                        if ($text === '') return null;
                        if (isset($stats['accepted_story_ids'][$storyId])) return null;
                        return [
                            'source_story' => $storyId,
                            'story_file' => $story['file'] ?? null,
                            'content_preview' => mb_substr($text, 0, 120),
                        ];
                    }, array_keys($storyMap), array_values($storyMap)))) : null,
                    'photo_frames_detected' => $stats['containers']['accepted'],
                    'text_frames_detected' => $stats['text']['accepted'],
                    'shape_layers_detected' => collect($pages)->sum(fn ($p) => collect($p['layers'] ?? [])->where('type', 'shape')->count()),
                    'line_layers_detected' => collect($pages)->sum(fn ($p) => collect($p['layers'] ?? [])->where('type', 'line')->count()),
                    'master_text_applied_count' => collect($pages)->sum(fn ($p) => collect($p['layers'] ?? [])->filter(fn ($l) => ($l['type'] ?? null) === 'text' && (bool) data_get($l, 'meta.from_master_page'))->count()),
                    'linked_images_found' => collect($pages)->sum(fn ($p) => collect($p['layers'] ?? [])->filter(fn ($l) => ($l['type'] ?? null) === 'photo' && !((bool) data_get($l, 'meta.image_missing')))->count()),
                    'linked_images_missing' => collect($pages)->sum(fn ($p) => collect($p['layers'] ?? [])->filter(fn ($l) => ($l['type'] ?? null) === 'photo' && (bool) data_get($l, 'meta.image_missing'))->count()),
                    'normalization_scale_x' => null,
                    'normalization_scale_y' => null,
                ],
            ];
        });
    }

    public function debugIdml(PhotobookContributorDesign $design, bool $debug = true): array { $schema = $this->parseToSchema($design, null, [], ['debug' => $debug, 'allow_out_of_bounds' => true]); return ['idml_zip_valid' => true, 'schema' => $schema] + ($schema['meta'] ?? []); }

    private function parseSpread(string $spreadFile, int $cw, int $ch, array $storyMap, array $resourceMaps, bool $allowOut, array &$stats, bool $isMasterSpread = false, ?int $forcedPageNumber = null, ?string $tmpDir = null, ?PhotobookContributorDesign $design = null): array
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
            $pageBounds[] = ['page_number' => $forcedPageNumber ?: $num, 'source_page_self' => (string) $p->getAttribute('Self'), 'min_x' => $b['minX'], 'min_y' => $b['minY'], 'max_x' => $b['maxX'], 'max_y' => $b['maxY'], 'width' => $b['maxX'] - $b['minX'], 'height' => $b['maxY'] - $b['minY']];
            $stats['pages_from_idml'][$num] = true;
        }
        $pages = []; foreach ($pageBounds as $pb) $pages[$pb['page_number']] = ['page_number' => $pb['page_number'], 'source_page_self' => $pb['source_page_self'] ?? null, 'frames' => [], 'texts' => [], 'decorations' => []];

        $nodes = $xp->query('.//*[local-name()="Rectangle" or local-name()="Polygon" or local-name()="Oval" or local-name()="TextFrame" or local-name()="GraphicLine"]', $best);
        $zIndex = 0;
        foreach ($nodes ?: [] as $node) {
            if (!$node instanceof DOMElement) continue;
            if (in_array($node->localName, ['Rectangle','Polygon','Oval'], true)) $stats['containers'][$node->localName]++;
            if ($node->localName === 'TextFrame') $stats['text']['raw']++;
            $obj = $this->objectBounds($xp, $node); if (!$obj) continue;
            $map = $this->mapBoundsToBestPage($obj['bounds'], $pageBounds);
            if (!$map) { if($node->localName==='TextFrame') { $stats['text']['rejected'][]=['self'=>$node->getAttribute('Self'),'reason'=>'mapped_page_missing']; $stats['text_frame_debug'][]=['source_object_id'=>$node->getAttribute('Self'),'source_story'=>(string)$node->getAttribute('ParentStory'),'spread_file'=>basename($spreadFile),'raw_item_transform'=>$node->getAttribute('ItemTransform'),'raw_geometric_bounds'=>$node->getAttribute('GeometricBounds'),'mapped_page'=>null,'accepted'=>'no','reject_reason'=>'mapped_page_missing']; } continue; }
            $rel=['minX'=>$obj['bounds']['minX']-$map['page']['min_x'],'minY'=>$obj['bounds']['minY']-$map['page']['min_y'],'maxX'=>$obj['bounds']['maxX']-$map['page']['min_x'],'maxY'=>$obj['bounds']['maxY']-$map['page']['min_y']];
            $scaled=$this->scaleBoundsToCanvas($rel,$map['page'],$cw,$ch);
            $abnormal = $scaled['x'] < -10 || $scaled['y'] < -10 || $scaled['width'] <= 0 || $scaled['height'] <= 0;
            if ($node->localName === 'GraphicLine') {
                $style = $this->resolveObjectVisualStyle($xp, $node, $resourceMaps ?? []);
                $pages[$map['page']['page_number']]['decorations'][] = ['id'=>'idml_line_'.$node->getAttribute('Self'),'type'=>'line','editable'=>false,'page_number'=>$map['page']['page_number'],'x'=>(int)round($scaled['x']),'y'=>(int)round($scaled['y']),'width'=>max(1,(int)round($scaled['width'])),'height'=>max(1,(int)round($scaled['height'])),'rotation'=>$this->rotationFromTransform($obj['transform'] ?? []),'stroke_color'=>$style['stroke_color'],'stroke_width'=>$style['stroke_width'] ?? 1.0,'color'=>$style['stroke_color'],'opacity'=>$style['opacity'] ?? 1.0,'z_index'=>$zIndex++,'source_object'=>$node->localName,'source_object_id'=>$node->getAttribute('Self'),'meta'=>array_merge(['spread_file'=>basename($spreadFile),'source_type'=>'GraphicLine'], $style)];
                continue;
            }

            if ($node->localName === 'TextFrame') {
                $storyId=(string)$node->getAttribute('ParentStory'); $story=$storyMap[$storyId] ?? null;
                if($storyId==='' || !$story || trim((string)($story['text']??''))==='') { $reason = !$story ? 'story_missing' : 'empty_text'; $stats['text']['rejected'][]=['self'=>$node->getAttribute('Self'),'parent_story'=>$storyId,'reason'=>$reason]; $stats['text_frame_debug'][]=['source_object_id'=>$node->getAttribute('Self'),'source_story'=>$storyId,'spread_file'=>basename($spreadFile),'raw_item_transform'=>$node->getAttribute('ItemTransform'),'raw_geometric_bounds'=>$node->getAttribute('GeometricBounds'),'mapped_page'=>$map['page']['page_number'],'accepted'=>'no','reject_reason'=>$reason]; continue; }
                $stats['text']['with_content']++;
                if ($abnormal && !$allowOut) {
                    $stats['abnormal_text_frames'][] = ['spread_file'=>basename($spreadFile),'text_frame_self'=>$node->getAttribute('Self'),'parent_story'=>$storyId,'text_preview'=>mb_substr(trim((string)($story['text'] ?? '')), 0, 80),'raw_bounds_spread'=>$obj['bounds'],'page_candidates'=>$map['candidates'],'selected_page'=>$map['page']['page_number'],'relative_bounds'=>$rel,'scaled_canvas_bounds'=>$scaled,'abnormal_reason'=>'abnormal_negative_coordinate'];
                    $stats['text']['rejected'][]=['self'=>$node->getAttribute('Self'),'parent_story'=>$storyId,'text_preview'=>mb_substr(trim((string)($story['text'] ?? '')),0,80),'page'=>$map['page']['page_number'],'bounds'=>$scaled,'reason'=>'abnormal_negative_coordinate'];
                    $stats['text_frame_debug'][]=['source_object_id'=>$node->getAttribute('Self'),'source_story'=>$storyId,'spread_file'=>basename($spreadFile),'raw_item_transform'=>$node->getAttribute('ItemTransform'),'raw_geometric_bounds'=>$node->getAttribute('GeometricBounds'),'mapped_page'=>$map['page']['page_number'],'accepted'=>'no','reject_reason'=>'abnormal_negative_coordinate'];
                    continue;
                }
                $stats['text']['accepted']++;
                $stats['accepted_story_ids'][$storyId] = true;
                                Log::debug('IDML text layer mapped', ['id'=>$node->getAttribute('Self'),'content'=>mb_substr(trim((string)($story['text'] ?? '')),0,60),'source_story'=>$storyId,'AppliedFont'=>$story['style']['source']['AppliedFont'] ?? null,'FontStyle'=>$story['style']['source']['FontStyle'] ?? null,'PointSize'=>$story['style']['source']['PointSize'] ?? null,'FillColor'=>$story['style']['source']['FillColor'] ?? null,'Justification'=>$story['style']['source']['Justification'] ?? null,'Leading'=>$story['style']['source']['Leading'] ?? null,'Tracking'=>$story['style']['source']['Tracking'] ?? null,'fontFamily'=>$story['style']['font_family'] ?? null,'fontSize'=>$story['style']['font_size'] ?? null,'fontWeight'=>$story['style']['font_weight'] ?? null,'color'=>$story['style']['color'] ?? null]);
                $partiallyOutside = $map['intersection'] < (($obj['bounds']['maxX']-$obj['bounds']['minX'])*($obj['bounds']['maxY']-$obj['bounds']['minY']));
                $stats['text_frame_debug'][]=['source_object_id'=>$node->getAttribute('Self'),'source_story'=>$storyId,'spread_file'=>basename($spreadFile),'raw_item_transform'=>$node->getAttribute('ItemTransform'),'raw_geometric_bounds'=>$node->getAttribute('GeometricBounds'),'mapped_page'=>$map['page']['page_number'],'accepted'=>'yes','reject_reason'=>null];
$pages[$map['page']['page_number']]['texts'][]=['id'=>'idml_text_'.($storyId !== '' ? $storyId : $node->getAttribute('Self')),'type'=>'text','page_number'=>$map['page']['page_number'],'x'=>(int)round($scaled['x']),'y'=>(int)round($scaled['y']),'width'=>(int)round($scaled['width']),'height'=>(int)round($scaled['height']),'rotation'=>$this->rotationFromTransform($obj['transform'] ?? []),'text'=>$story['text'],'editable'=>true,'z_index'=>$zIndex++,'source_story'=>$storyId,'source_object_id'=>$node->getAttribute('Self'),'source_object'=>'TextFrame','style'=>$story['style'] ?? [],'meta'=>['spread_file'=>basename($spreadFile),'raw_bounds'=>$obj['bounds'],'raw_item_transform'=>$node->getAttribute('ItemTransform'),'raw_geometric_bounds'=>$node->getAttribute('GeometricBounds'),'mapped_page'=>$map['page']['page_number'],'raw_path_points'=>$obj['points'],'abnormal'=>$abnormal,'page_candidates'=>$map['candidates'],'partially_outside_page'=>$partiallyOutside,'visible_as_clipped_text'=>$partiallyOutside || $abnormal,'outside_reason'=>$abnormal ? 'bounds_outside_or_negative' : ($map['intersection'] <= 0 ? 'outside_page_no_intersection' : null),'source_spread'=>basename($spreadFile),'source_story'=>$storyId,'source_object_id'=>$node->getAttribute('Self'),'source_self_id'=>$node->getAttribute('Self'),'source_type'=>'TextFrame','classification_reason'=>'text_frame_parent_story','has_image_child'=>false,'has_link_resource_uri'=>false,'link_resource_uri'=>null,'is_master_page_item'=>$isMasterSpread]];
                continue;
            }

            $containerStoryId = trim((string) $node->getAttribute('ParentStory'));
            $containerStory = $containerStoryId !== '' ? ($storyMap[$containerStoryId] ?? null) : null;
            if ($containerStoryId !== '' && $containerStory && trim((string) ($containerStory['text'] ?? '')) !== '') {
                $stats['text']['with_content']++;
                $stats['text']['accepted']++;
                $stats['accepted_story_ids'][$containerStoryId] = true;
                $pages[$map['page']['page_number']]['texts'][] = [
                    'id' => 'idml_text_'.$containerStoryId,
                    'type' => 'text',
                    'page_number' => $map['page']['page_number'],
                    'x' => (int) round($scaled['x']),
                    'y' => (int) round($scaled['y']),
                    'width' => (int) round($scaled['width']),
                    'height' => (int) round($scaled['height']),
                    'rotation' => $this->rotationFromTransform($obj['transform'] ?? []),
                    'text' => $containerStory['text'],
                    'editable' => true,
                    'source_story' => $containerStoryId,'z_index'=>$zIndex++,
                    'source_object_id' => $node->getAttribute('Self'),
                    'source_object' => $node->localName,
                    'style' => $containerStory['style'] ?? [],
                    'meta' => [
                        'spread_file' => basename($spreadFile),
                        'source_story' => $containerStoryId,
                        'source_object_id' => $node->getAttribute('Self'),
                        'source_type' => $node->localName,
                        'source_self_id' => $node->getAttribute('Self'),
                        'classification_reason' => 'parent_story_text_container',
                        'has_image_child' => false,
                        'has_link_resource_uri' => false,
                        'link_resource_uri' => null,
                        'is_master_page_item' => $isMasterSpread,
                    ],
                ];
                continue;
            }

            $hasImage = $this->hasChildTag($xp, $node, 'Image'); if($hasImage) $stats['containers']['objects_with_image']++;
            $photoEval = $this->classifyGraphicContainerAsPhotoCandidate($xp, $node, $obj, $map, $pageBounds, $scaled, $abnormal);
            if(!$photoEval['accepted']) {
                if (($map['intersection'] ?? 0) > 0) {
                    $style = $this->resolveObjectVisualStyle($xp, $node, $resourceMaps ?? []);
                    $pages[$map['page']['page_number']]['decorations'][] = ['id'=>'idml_shape_'.$node->getAttribute('Self'),'type'=>'shape','editable'=>false,'page_number'=>$map['page']['page_number'],'x'=>(int)round($scaled['x']),'y'=>(int)round($scaled['y']),'width'=>(int)round($scaled['width']),'height'=>(int)round($scaled['height']),'rotation'=>$this->rotationFromTransform($obj['transform'] ?? []),'fill_color'=>$style['fill_color'],'stroke_color'=>$style['stroke_color'],'stroke_width'=>$style['stroke_width'] ?? null,'opacity'=>$style['opacity'] ?? 1.0,'z_index'=>$zIndex++,'source_object'=>$node->localName,'source_object_id'=>$node->getAttribute('Self'),'meta'=>array_merge($photoEval['debug'], $style)];
                    continue;
                }
                $stats['containers']['rejected'][] = array_merge(['spread_file'=>basename($spreadFile),'object_self'=>$node->getAttribute('Self'),'object_type'=>$node->localName,'has_image_child'=>$hasImage], $photoEval['debug']);
                continue;
            }
            if($abnormal && !$allowOut){ $stats['abnormal_objects'][]=['spread_file'=>basename($spreadFile),'object_self'=>$node->getAttribute('Self'),'object_type'=>$node->localName,'canvas_bounds'=>$scaled]; continue; }
            $stats['containers']['accepted']++;
            $imageMeta = $this->resolveImageLinkMetadata($xp, $node, $tmpDir, $design);
            $pages[$map['page']['page_number']]['frames'][]=['id'=>'idml_frame_'.$node->getAttribute('Self'),'type'=>'photo','page_number'=>$map['page']['page_number'],'x'=>(int)round($scaled['x']),'y'=>(int)round($scaled['y']),'width'=>(int)round($scaled['width']),'height'=>(int)round($scaled['height']),'rotation'=>$this->rotationFromTransform($obj['transform'] ?? []),'z_index'=>$zIndex++,'source_object'=>$node->localName,'source_object_id'=>$node->getAttribute('Self'),'placeholder'=>'Foto','polygon_points'=>$this->polygonPoints($obj['points'],$map['page'],$obj['transform'],$cw,$ch),'image_url'=>$imageMeta['image_url'],'original_image_url'=>$imageMeta['original_image_url'],'asset_url'=>$imageMeta['asset_url'],'media_url'=>$imageMeta['media_url'],'preview_url'=>$imageMeta['preview_url'],'meta'=>array_merge(['spread_file'=>basename($spreadFile),'raw_bounds'=>$obj['bounds'],'mapped_page'=>$map['page']['page_number'],'detection_reason'=>$photoEval['reason'],'detection_confidence'=>$photoEval['confidence'],'style_name'=>$photoEval['debug']['applied_object_style'] ?? null,'label'=>$photoEval['debug']['label'] ?? null],$photoEval['debug'],$imageMeta['meta'])];
        }

        return ['pages'=>array_values($pages),'debug'=>['spread_file'=>basename($spreadFile),'is_master_spread'=>$isMasterSpread,'wrapper_detected'=>$wrapper,'spread_self'=>$best->getAttribute('Self'),'page_count_attr'=>$best->getAttribute('PageCount'),'child_pages_count'=>count($pageBounds),'rectangle_count'=>$stats['containers']['Rectangle'],'polygon_count'=>$stats['containers']['Polygon'],'oval_count'=>$stats['containers']['Oval'],'text_frame_count'=>$stats['text']['raw']]];
    }

    private function buildStoryMap(array $storyFiles, array $resourceMaps, int $canvasWidth, int $canvasHeight, bool $debug = false): array
    {
        $out=[];$dbg=[];$with=0;
        foreach($storyFiles as $f){
            $d=new DOMDocument();$d->load($f);$x=new DOMXPath($d);
            foreach(($x->query('//*[local-name()="Story"]')?:[]) as $s){
                if(!$s instanceof DOMElement) continue; $id=$s->getAttribute('Self'); if($id==='') continue;
                $parts=[]; foreach(($x->query('.//*[local-name()="Content" or local-name()="Br"]',$s)?:[]) as $n){ if(!$n instanceof DOMElement) continue; $parts[]=$n->localName==='Br' ? "
" : $n->textContent; }
                $text=trim(preg_replace("/
{3,}/", "

", implode('', $parts))); if($text!=='') $with++;
                $styleNode = $x->query('.//*[local-name()="CharacterStyleRange" and .//*[local-name()="Content" and normalize-space(text())!=""]]',$s)->item(0) ?: $x->query('.//*[local-name()="CharacterStyleRange"]',$s)->item(0);
                $paragraphNode = $x->query('.//*[local-name()="ParagraphStyleRange"]',$s)->item(0);
                $style = $this->resolveTextStyle($styleNode instanceof DOMElement ? $styleNode : null, $paragraphNode instanceof DOMElement ? $paragraphNode : null, $resourceMaps, $canvasHeight);
                $out[$id]=['text'=>$text,'style'=>$style,'file'=>basename($f)];
                if($debug){
                    $dbg[]=['story'=>$id,'text_preview'=>mb_substr($text,0,40),'AppliedFont'=>$style['source']['AppliedFont'] ?? null,'FontStyle'=>$style['source']['FontStyle'] ?? null,'PointSize'=>$style['source']['PointSize'] ?? null,'FillColor'=>$style['source']['FillColor'] ?? null,'Justification'=>$style['source']['Justification'] ?? null,'Leading'=>$style['source']['Leading'] ?? null,'Tracking'=>$style['source']['Tracking'] ?? null,'fontFamily'=>$style['font_family'],'fontSize'=>$style['font_size'],'fontWeight'=>$style['font_weight'],'color'=>$style['color']];
                }
            }
        }
        return ['map'=>$out,'stories_with_content'=>$with,'debug'=>$dbg];
    }

    private function resolveTextStyle(?DOMElement $characterNode, ?DOMElement $paragraphNode, array $resourceMaps, int $canvasHeight): array
    {
        $appliedParagraphStyle = (string) ($paragraphNode?->getAttribute('AppliedParagraphStyle') ?: '');
        $paragraphResolved = $this->resolveParagraphStyleRecursive($appliedParagraphStyle, $resourceMaps['paragraph_styles'] ?? []);
        $styleChain = $paragraphResolved['chain'] ?? [];
        $resolvedParagraphStyle = $paragraphResolved['style'] ?? [];

        $appliedFont = (string) ($characterNode?->getAttribute('AppliedFont') ?: ($resolvedParagraphStyle['AppliedFont'] ?? ''));
        $fontStyleRaw = (string) ($characterNode?->getAttribute('FontStyle') ?: ($resolvedParagraphStyle['FontStyle'] ?? ''));
        $pointSize = $this->toFloatOrNull($characterNode?->getAttribute('PointSize'));
        if ($pointSize === null) $pointSize = $this->toFloatOrNull($resolvedParagraphStyle['PointSize'] ?? null);
        $fillColor = (string) ($characterNode?->getAttribute('FillColor') ?: ($resolvedParagraphStyle['FillColor'] ?? 'Color/Black'));
        $justification = (string) ($paragraphNode?->getAttribute('Justification') ?: ($resolvedParagraphStyle['Justification'] ?? 'LeftAlign'));
        $leadingRaw = (string) ($characterNode?->getAttribute('Leading') ?: ($resolvedParagraphStyle['Leading'] ?? 'Auto'));
        $tracking = $this->toFloatOrNull($characterNode?->getAttribute('Tracking'));
        if ($tracking === null) $tracking = $this->toFloatOrNull($resolvedParagraphStyle['Tracking'] ?? null);
        $tracking ??= 0.0;

        $fontFamily = $this->resolveFontFamily($appliedFont, $resourceMaps['fonts'] ?? []);
        $fontWeight = $this->mapFontWeight(($appliedFont.' '.$fontStyleRaw));
        $fontStyle = preg_match('/italic|oblique/i', $fontStyleRaw) ? 'italic' : 'normal';
        $fontSize = $pointSize ?? 24.0;
        if($fontSize <= 0){ $fontSize = 24.0; }
        $lineHeight = null;
        if (strcasecmp($leadingRaw, 'Auto') === 0 || $leadingRaw==='') { $lineHeight = 1.2; }
        else { $lineHeight = max(0.1, $this->toFloatOrNull($leadingRaw) ?? ($pointSize ?? 12)); }

        return [
            'font_family'=>$fontFamily,
            'font_size'=>$fontSize,
            'font_weight'=>$fontWeight,
            'font_style'=>$fontStyle,
            'color'=>$this->resolveColorToHex($fillColor, $resourceMaps['colors'] ?? []),
            'text_align'=>$this->mapJustification($justification),
            'line_height'=>$lineHeight,
            'letter_spacing'=>$tracking,
            'source'=>['AppliedParagraphStyle'=>$appliedParagraphStyle,'BasedOnChain'=>$styleChain,'AppliedFont'=>$appliedFont,'FontStyle'=>$fontStyleRaw,'PointSize'=>$pointSize,'FillColor'=>$fillColor,'Justification'=>$justification,'Leading'=>$leadingRaw,'Tracking'=>$tracking],
        ];
    }

    private function buildResourceMaps(string $tmpDir): array
    {
        $colors=['Color/Black'=>'#000000','Color/Paper'=>'#FFFFFF'];
        $fonts=[];
        $paragraphStyles = [];
        $objectStyles = [];
        foreach ([$tmpDir.'/Resources/Graphic.xml',$tmpDir.'/Resources/Styles.xml'] as $file) {
            if(!is_file($file)) continue; $dom=new DOMDocument(); $dom->load($file); $xp=new DOMXPath($dom);
            foreach(($xp->query('//*[local-name()="Color"]')?:[]) as $n){ if(!$n instanceof DOMElement) continue; $name='Color/'.$n->getAttribute('Name'); $space=$n->getAttribute('Space'); $value=trim($n->getAttribute('ColorValue')); if($value!=='') $colors[$name]=$this->colorValueToHex($space,$value); }
        }
        $stylesFile = $tmpDir.'/Resources/Styles.xml';
        if (is_file($stylesFile)) {
            $dom = new DOMDocument(); $dom->load($stylesFile); $xp = new DOMXPath($dom);
            foreach (($xp->query('//*[local-name()="ParagraphStyle"]') ?: []) as $n) {
                if (! $n instanceof DOMElement) continue;
                $self = trim((string) $n->getAttribute('Self'));
                if ($self === '') continue;
                $paragraphStyles[$self] = [
                    'Self' => $self,
                    'BasedOn' => $this->readStyleValueFromNode($xp, $n, 'BasedOn'),
                    'AppliedFont' => $this->readStyleValueFromNode($xp, $n, 'AppliedFont'),
                    'FontStyle' => $this->readStyleValueFromNode($xp, $n, 'FontStyle'),
                    'PointSize' => $this->readStyleValueFromNode($xp, $n, 'PointSize'),
                    'FillColor' => $this->readStyleValueFromNode($xp, $n, 'FillColor'),
                    'Justification' => $this->readStyleValueFromNode($xp, $n, 'Justification'),
                    'Leading' => $this->readStyleValueFromNode($xp, $n, 'Leading'),
                    'Tracking' => $this->readStyleValueFromNode($xp, $n, 'Tracking'),
                ];
            }
            foreach (($xp->query('//*[local-name()="ObjectStyle"]') ?: []) as $n) {
                if (! $n instanceof DOMElement) continue;
                $self = trim((string) $n->getAttribute('Self'));
                if ($self === '') continue;
                $objectStyles[$self] = [
                    'Self' => $self,
                    'BasedOn' => $this->readStyleValueFromNode($xp, $n, 'BasedOn'),
                    'FillColor' => $this->readStyleValueFromNode($xp, $n, 'FillColor'),
                    'StrokeColor' => $this->readStyleValueFromNode($xp, $n, 'StrokeColor'),
                    'FillTint' => $this->readStyleValueFromNode($xp, $n, 'FillTint'),
                    'StrokeTint' => $this->readStyleValueFromNode($xp, $n, 'StrokeTint'),
                    'StrokeWeight' => $this->readStyleValueFromNode($xp, $n, 'StrokeWeight'),
                    'Opacity' => $this->readStyleValueFromNode($xp, $n, 'Opacity'),
                    'TransparencySetting' => $this->readStyleValueFromNode($xp, $n, 'TransparencySetting'),
                ];
            }
        }
        $fontFile=$tmpDir.'/Resources/Fonts.xml';
        if(is_file($fontFile)){ $dom=new DOMDocument(); $dom->load($fontFile); $xp=new DOMXPath($dom); foreach(($xp->query('//*[local-name()="FontFamily" or local-name()="Font"]')?:[]) as $n){ if(!$n instanceof DOMElement) continue; $name=$n->getAttribute('Name') ?: $n->getAttribute('FontFamily'); if($name!=='') $fonts[strtolower($name)]=$name; }}
        return ['colors'=>$colors,'fonts'=>$fonts, 'paragraph_styles'=>$paragraphStyles, 'object_styles' => $objectStyles];
    }
    private function resolveParagraphStyleRecursive(string $styleSelf, array $paragraphStyles, array $visited = []): array
    {
        if ($styleSelf === '' || isset($visited[$styleSelf]) || !isset($paragraphStyles[$styleSelf])) return ['style' => [], 'chain' => []];
        $visited[$styleSelf] = true;
        $current = $paragraphStyles[$styleSelf];
        $baseSelf = trim((string) ($current['BasedOn'] ?? ''));
        $hasParent = $baseSelf !== '' && $baseSelf !== 'n' && $baseSelf !== '$ID/[No paragraph style]';
        $base = $hasParent ? $this->resolveParagraphStyleRecursive($baseSelf, $paragraphStyles, $visited) : ['style' => [], 'chain' => []];
        $merged = $base['style'] ?? [];
        foreach (['AppliedFont','FontStyle','PointSize','FillColor','Justification','Leading','Tracking'] as $key) {
            $v = trim((string) ($current[$key] ?? ''));
            if ($v !== '') $merged[$key] = $v;
        }
        return ['style' => $merged, 'chain' => array_values(array_filter(array_merge($base['chain'] ?? [], [$styleSelf])))];
    }
    private function readStyleValueFromNode(DOMXPath $xp, DOMElement $node, string $key): string
    {
        $attr = trim((string) $node->getAttribute($key));
        if ($attr !== '') return $attr;
        $propertiesNode = $xp->query('./*[local-name()="Properties"]/*[local-name()="'.$key.'"]', $node)->item(0);
        if ($propertiesNode instanceof DOMElement) return trim($propertiesNode->textContent);
        return '';
    }
    private function readDesignMapReferences(string $tmpDir): array { $f=$tmpDir.'/designmap.xml'; if(!is_file($f)) return ['spreads'=>[],'master_spreads'=>[],'stories'=>[]]; $xml=simplexml_load_file($f); if(!$xml instanceof SimpleXMLElement) return ['spreads'=>[],'master_spreads'=>[],'stories'=>[]]; $all=$xml->xpath('//@src') ?: []; $r=['spreads'=>[],'master_spreads'=>[],'stories'=>[]]; foreach($all as $src){$p=trim((string)$src); if(Str::startsWith($p,'Spreads/'))$r['spreads'][]=$p; if(Str::startsWith($p,'MasterSpreads/'))$r['master_spreads'][]=$p; if(Str::startsWith($p,'Stories/'))$r['stories'][]=$p;} return $r; }
    private function objectBounds(DOMXPath $xp, DOMElement $node): ?array { $t=$this->parseTransform($node->getAttribute('ItemTransform')); $raw=[]; foreach(($xp->query('.//*[local-name()="PathPointType"]',$node) ?: []) as $pp){ if(!$pp instanceof DOMElement) continue; $a=trim($pp->getAttribute('Anchor')); $v=preg_split('/\s+/', $a); if(count($v)<2) continue; $raw[]=['x'=>(float)$v[0],'y'=>(float)$v[1]]; } if(empty($raw)){ $b=$this->boundsFromGeometric($node->getAttribute('GeometricBounds'), $t); return $b ? ['bounds'=>$b,'points'=>[],'transform'=>$t] : null; } $abs=[]; foreach($raw as $p) $abs[]=$this->transformPoint($p['x'],$p['y'],$t); return ['bounds'=>$this->boundsFromPoints($abs),'points'=>$raw,'transform'=>$t]; }
    private function boundsFromGeometric(string $gb, array $t): ?array { $p=preg_split('/\s+/', trim($gb)); if(count($p)!==4) return null; $y1=(float)$p[0];$x1=(float)$p[1];$y2=(float)$p[2];$x2=(float)$p[3]; $pts=[[$x1,$y1],[$x2,$y1],[$x2,$y2],[$x1,$y2]]; $a=[]; foreach($pts as $pt) $a[]=$this->transformPoint($pt[0],$pt[1],$t); return $this->boundsFromPoints($a); }
    private function parseTransform(?string $transform): array { $p=preg_split('/\s+/', trim((string)$transform)); return ['a'=>(float)($p[0]??1),'b'=>(float)($p[1]??0),'c'=>(float)($p[2]??0),'d'=>(float)($p[3]??1),'tx'=>(float)($p[4]??0),'ty'=>(float)($p[5]??0)]; }
    private function rotationFromTransform(array $m): float { $a=(float)($m['a']??1); $b=(float)($m['b']??0); return round(rad2deg(atan2($b, $a)), 2); }
    private function transformPoint(float $x, float $y, array $m): array { return ['x'=>$m['a']*$x + $m['c']*$y + $m['tx'], 'y'=>$m['b']*$x + $m['d']*$y + $m['ty']]; }
    private function boundsFromPoints(array $points): array { $xs=array_column($points,'x'); $ys=array_column($points,'y'); return ['minX'=>min($xs),'minY'=>min($ys),'maxX'=>max($xs),'maxY'=>max($ys)]; }
    private function intersectionArea(array $a, array $b): float { $ix=max(0,min($a['maxX'],$b['max_x'])-max($a['minX'],$b['min_x'])); $iy=max(0,min($a['maxY'],$b['max_y'])-max($a['minY'],$b['min_y'])); return $ix*$iy; }
    private function mapBoundsToBestPage(array $obj, array $pages): ?array { $best=null; $area=-1; $c=[]; foreach($pages as $p){ $a=$this->intersectionArea($obj,$p); $cx=max($p['min_x'], min(($obj['minX']+$obj['maxX'])/2, $p['max_x'])); $cy=max($p['min_y'], min(($obj['minY']+$obj['maxY'])/2, $p['max_y'])); $dist=abs((($obj['minX']+$obj['maxX'])/2)-$cx)+abs((($obj['minY']+$obj['maxY'])/2)-$cy); $c[]=['page_number'=>$p['page_number'],'page_min_x'=>$p['min_x'],'page_min_y'=>$p['min_y'],'page_max_x'=>$p['max_x'],'page_max_y'=>$p['max_y'],'intersection_area'=>$a,'distance_to_page'=>$dist]; if($a>$area || ($a===$area && $dist < ($bestDist ?? INF))){$area=$a;$best=$p;$bestDist=$dist;} } return $best?['page'=>$best,'intersection'=>max(0,$area),'candidates'=>$c]:null; }
    private function scaleBoundsToCanvas(array $relativeBounds, array $pageBounds, int $canvasWidth, int $canvasHeight): array { $sx=$canvasWidth/max(1,$pageBounds['width']); $sy=$canvasHeight/max(1,$pageBounds['height']); return ['x'=>$relativeBounds['minX']*$sx,'y'=>$relativeBounds['minY']*$sy,'width'=>($relativeBounds['maxX']-$relativeBounds['minX'])*$sx,'height'=>($relativeBounds['maxY']-$relativeBounds['minY'])*$sy]; }
    private function polygonPoints(array $points, array $pageBounds, array $t, int $cw, int $ch): ?array { if(empty($points)) return null; $sx=$cw/max(1,$pageBounds['width']); $sy=$ch/max(1,$pageBounds['height']); $out=[]; foreach($points as $pt){$abs=$this->transformPoint($pt['x'],$pt['y'],$t); $out[]=['x'=>(int)round(($abs['x']-$pageBounds['min_x'])*$sx),'y'=>(int)round(($abs['y']-$pageBounds['min_y'])*$sy)];} return $out; }
    private function classifyGraphicContainerAsPhotoCandidate(DOMXPath $xp, DOMElement $node, array $obj, array $map, array $pageBounds, array $scaled, bool $abnormal): array
    {
        $keywords = ['photo','foto','image','picture','placeholder','frame','foto utama','gambar'];
        $style = strtolower((string) $node->getAttribute('AppliedObjectStyle'));
        $graphicStyle = strtolower((string) $node->getAttribute('AppliedGraphicObjectStyle'));
        $labelRaw = trim((string) $node->getAttribute('Label'));
        $nameRaw = trim((string) $node->getAttribute('Name'));
        $scriptLabelRaw = trim((string) $node->getAttribute('ScriptLabel'));
        $label = strtolower(trim($labelRaw.' '.$nameRaw.' '.$scriptLabelRaw));
        $hasImage = $this->hasChildTag($xp, $node, 'Image');
        $linkNode = $xp->query('.//*[local-name()="Link"]', $node)->item(0);
        $linkUri = $linkNode instanceof DOMElement ? trim((string) $linkNode->getAttribute('LinkResourceURI')) : '';
        $hasLinkResourceUri = $linkUri !== '';
        $hasStory = $node->hasAttribute('ParentStory') && trim((string) $node->getAttribute('ParentStory')) !== '';
        $sourceSelfId = (string) $node->getAttribute('Self');
        $w = max(0.0, $obj['bounds']['maxX'] - $obj['bounds']['minX']);
        $h = max(0.0, $obj['bounds']['maxY'] - $obj['bounds']['minY']);
        $area = $w * $h;
        $page = $map['page'];
        $pageW = max(1.0, $page['width']); $pageH = max(1.0, $page['height']);
        $isBg = $w >= ($pageW * 0.95) && $h >= ($pageH * 0.95);
        $isTiny = $w < max(15.0, ($pageW * 0.04)) || $h < max(15.0, ($pageH * 0.04));
        $isThinLine = min($w, $h) <= 5.0 || max($w, $h) / max(1, min($w, $h)) >= 15.0;
        $keywordMatch = Str::contains($style, $keywords) || Str::contains($graphicStyle, $keywords) || Str::contains($label, $keywords);
        $largeEnough = $scaled['width'] >= 120 && $scaled['height'] >= 120 && $area >= (($pageW * $pageH) * 0.015);
        $isOutOfPage = $map['intersection'] <= 0;
        $isTextBackground = $hasStory || Str::contains($style, ['text','caption']) || Str::contains($graphicStyle, ['text','caption']);
        $nearPhotoAspect = (($scaled['width'] >= 100 && $scaled['height'] >= 100) && ((($scaled['width'] / max(1, $scaled['height'])) >= 0.45) && (($scaled['width'] / max(1, $scaled['height'])) <= 2.4)));

        $accepted = false; $reason = 'decoration_shape'; $confidence = 'low';
        if ($isOutOfPage) { $reason = 'abnormal_or_outside_page'; }
        elseif ($isBg) { $reason = 'background_full_page_shape'; }
        elseif ($isThinLine) { $reason = 'graphic_line'; }
        elseif ($isTiny) { $reason = 'too_small'; }
        elseif ($isTextBackground) { $reason = 'text_background_or_story_bound'; }
        elseif ($hasImage && $hasLinkResourceUri) { $accepted = true; $reason = 'has_image_child_and_link_resource_uri'; $confidence = 'high'; }
        elseif ($hasImage) { $accepted = true; $reason = 'has_image_child'; $confidence = 'high'; }
        elseif ($hasLinkResourceUri) { $accepted = true; $reason = 'has_link_resource_uri'; $confidence = 'high'; }
        elseif ($keywordMatch || $largeEnough || $nearPhotoAspect) { $reason = 'layout_photo_like_empty_container'; }
        else { $reason = 'no_image_or_link_resource_uri'; }

        return ['accepted'=>$accepted,'reason'=>$reason,'confidence'=>$confidence,'debug'=>[
            'page_number'=>$map['page']['page_number'],
            'classification_reason' => $reason,
            'has_image_child' => $hasImage,
            'has_link_resource_uri' => $hasLinkResourceUri,
            'link_resource_uri' => $linkUri !== '' ? $linkUri : null,
            'source_self_id' => $sourceSelfId,
            'source_type' => $node->localName,
            'applied_object_style'=>$style,
            'applied_graphic_object_style'=>$graphicStyle,
            'label'=>$labelRaw,
            'name'=>$nameRaw,
            'script_label'=>$scriptLabelRaw,
            'geometric_bounds'=>$node->getAttribute('GeometricBounds'),
            'path_points'=>$obj['points'],
            'x'=>$scaled['x'],'y'=>$scaled['y'],'width'=>$scaled['width'],'height'=>$scaled['height'],
            'area'=>$area,'page_width'=>$pageW,'page_height'=>$pageH,
            'rejection_reason'=>$accepted ? null : $reason,
        ]];
    }
    private function hasChildTag(DOMXPath $xp, DOMElement $node, string $tag): bool { return ($xp->query('.//*[local-name()="'.$tag.'"]',$node)?->length ?? 0) > 0; }
    private function buildEditableLayers(array $texts, array $frames, array $decorations = []): array
    {
        $textLayers = collect($texts)->map(function (array $text) {
            return [
                'type' => 'text',
                'id' => $text['id'] ?? null,
                'content' => $text['text'] ?? '',
                'x' => (int) ($text['x'] ?? 0),
                'y' => (int) ($text['y'] ?? 0),
                'width' => (int) ($text['width'] ?? 0),
                'height' => (int) ($text['height'] ?? 0),
                'rotation' => (float) ($text['rotation'] ?? 0),
                'opacity' => 1,
                'fontFamily' => $text['style']['font_family'] ?? null,
                'fontSize' => isset($text['style']['font_size']) ? (float) $text['style']['font_size'] : null,
                'fontWeight' => $text['style']['font_weight'] ?? 'normal',
                'fontStyle' => $text['style']['font_style'] ?? 'normal',
                'color' => $text['style']['color'] ?? '#000000',
                'textAlign' => $text['style']['text_align'] ?? 'left',
                'lineHeight' => isset($text['style']['line_height']) ? (float) $text['style']['line_height'] : null,
                'letterSpacing' => isset($text['style']['letter_spacing']) ? (float) $text['style']['letter_spacing'] : null,
                'source_object_id' => $text['source_object_id'] ?? null,
                'source_story' => $text['source_story'] ?? null,
                'meta' => $text['meta'] ?? [],
            ];
        })->all();

        $photoLayers = collect($frames)->map(function (array $frame) {
            return [
                'type' => 'photo',
                'id' => $frame['id'] ?? null,
                'x' => (int) ($frame['x'] ?? 0),
                'y' => (int) ($frame['y'] ?? 0),
                'width' => (int) ($frame['width'] ?? 0),
                'height' => (int) ($frame['height'] ?? 0),
                'rotation' => (float) ($frame['rotation'] ?? 0),
                'opacity' => 1,
                'image_url' => $frame['image_url'] ?? null,
                'original_image_url' => $frame['original_image_url'] ?? null,
                'asset_url' => $frame['asset_url'] ?? null,
                'media_url' => $frame['media_url'] ?? null,
                'preview_url' => $frame['preview_url'] ?? null,
                'source_object_id' => $frame['source_object_id'] ?? null,
                'meta' => $frame['meta'] ?? [],
            ];
        })->all();

        $shapeLayers = collect($decorations)->map(function (array $shape) {
            $meta = (array) ($shape['meta'] ?? []);
            $layerType = ($shape['type'] ?? 'shape') === 'line' ? 'line' : 'shape';
            $fillColor = $shape['fill_color'] ?? $shape['backgroundColor'] ?? $shape['color'] ?? null;
            $strokeColor = $shape['stroke_color'] ?? null;
            $layer = [
                'type' => $layerType,
                'id' => $shape['id'] ?? null,
                'editable' => false,
                'x' => (int) ($shape['x'] ?? 0),
                'y' => (int) ($shape['y'] ?? 0),
                'width' => (int) ($shape['width'] ?? 0),
                'height' => (int) ($shape['height'] ?? 0),
                'rotation' => (float) ($shape['rotation'] ?? 0),
                'opacity' => isset($shape['opacity']) ? (float) $shape['opacity'] : 1,
                'source_object_id' => $shape['source_object_id'] ?? null,
                'meta' => $meta,
            ];
            if ($layerType === 'line') {
                $layer['stroke_color'] = $strokeColor;
                $layer['stroke_width'] = isset($shape['stroke_width']) ? (float) $shape['stroke_width'] : 1.0;
                $layer['color'] = $strokeColor;
            } else {
                $layer['fill_color'] = $fillColor;
                $layer['stroke_color'] = $strokeColor;
                $layer['stroke_width'] = isset($shape['stroke_width']) ? (float) $shape['stroke_width'] : null;
                $layer['backgroundColor'] = $fillColor;
                $layer['color'] = $fillColor;
            }
            $layer['z_index'] = isset($shape['z_index']) ? (int) $shape['z_index'] : null;
            return $layer;
        })->all();

        $seen = [];
        $deduped = collect(array_merge($shapeLayers, $photoLayers, $textLayers))
            ->filter(function (array $layer) use (&$seen) {
                $key = $this->buildLayerDedupKey($layer);
                if (isset($seen[$key])) {
                    return false;
                }
                $seen[$key] = true;
                return true;
            })
            ->values()
            ->all();

        usort($deduped, fn (array $a, array $b) => ((int) ($a['z_index'] ?? PHP_INT_MAX)) <=> ((int) ($b['z_index'] ?? PHP_INT_MAX)));
        foreach ($deduped as $index => &$layer) {
            $layer['z_index'] = isset($layer['z_index']) ? (int) $layer['z_index'] : $index;
        }

        return $deduped;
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

    private function toFloatOrNull(?string $v): ?float { $v=trim((string)$v); return $v===''||!is_numeric($v) ? null : (float)$v; }
    private function pointToCanvasSize(?float $pt, int $canvasHeight): float { if(!$pt||$pt<=0) return 0.0; return round($pt * ($canvasHeight / 300.0), 2); }
    private function mapJustification(string $j): string { return match($j){ 'CenterAlign'=>'center','RightAlign'=>'right','FullyJustified'=>'justify', default=>'left' }; }
    private function mapFontWeight(string $source): string { $s=strtolower($source); if(str_contains($s,'black')||str_contains($s,'heavy')) return 'heavy'; if(str_contains($s,'bold')) return 'bold'; if(str_contains($s,'semibold')||str_contains($s,'semi bold')||str_contains($s,'demi')) return 'semibold'; if(str_contains($s,'medium')) return 'medium'; return 'normal'; }
    private function resolveFontFamily(string $appliedFont, array $fonts): string { $base=trim((string)$appliedFont); if($base==='') return ''; $clean=preg_replace('/^font\//i','',$base); $parts=explode('	',$clean); $name=trim($parts[0] ?? $clean); return $fonts[strtolower($name)] ?? $name; }
    private function resolveColorToHex(string $fillColor, array $colors): string
    {
        $ref = trim($fillColor);
        if ($ref === '') return '#000000';
        if ($ref === 'Color/Black') return '#000000';
        if ($ref === 'Color/Paper') return '#FFFFFF';
        if ($ref === 'Color/Gray') return $colors[$ref] ?? '#F0F0F0';
        if ($ref === 'Color/Placeholder Images') return $colors[$ref] ?? '#CCCCCC';
        if (isset($colors[$ref])) return $colors[$ref];
        if (str_starts_with($ref, 'Color/') && isset($colors['Color/'.basename($ref)])) return $colors['Color/'.basename($ref)];

        return '#000000';
    }
    private function colorValueToHex(string $space, string $value): string {
        $vals=array_map('floatval', preg_split('/\s+/', trim($value)) ?: []);
        if(strcasecmp($space,'RGB')===0 && count($vals)>=3){ return sprintf('#%02X%02X%02X', (int)round($vals[0]), (int)round($vals[1]), (int)round($vals[2])); }
        if(strcasecmp($space,'CMYK')===0 && count($vals)>=4){
            [$cRaw,$mRaw,$yRaw,$kRaw] = array_slice($vals, 0, 4);
            $c=max(0,min(100,$cRaw))/100;
            $m=max(0,min(100,$mRaw))/100;
            $y=max(0,min(100,$yRaw))/100;
            $k=max(0,min(100,$kRaw))/100;
            $r=(int)round(255*(1-$c)*(1-$k));
            $g=(int)round(255*(1-$m)*(1-$k));
            $b=(int)round(255*(1-$y)*(1-$k));
            return sprintf('#%02X%02X%02X',$r,$g,$b);
        }
        return '#000000';
    }
    private function resolveObjectFillColor(DOMElement $node, array $resourceMaps): ?string
    {
        $source = trim((string) $node->getAttribute('FillColor'));
        $tint = $this->toFloatOrNull($node->getAttribute('FillTint'));
        if ($source === '' || $source === 'n') {
            $style = $this->resolveObjectStyleRecursive((string) ($node->getAttribute('AppliedObjectStyle') ?: $node->getAttribute('AppliedGraphicObjectStyle')), $resourceMaps['object_styles'] ?? []);
            $source = trim((string) ($style['FillColor'] ?? ''));
            $tint ??= $this->toFloatOrNull($style['FillTint'] ?? null);
        }
        $hex = $this->resolveColorRefToHex($source, $resourceMaps['colors'] ?? []);
        return $hex ? $this->applyTintToHex($hex, $tint) : null;
    }
    private function resolveObjectStrokeColor(DOMElement $node, array $resourceMaps): ?string
    {
        $source = trim((string) $node->getAttribute('StrokeColor'));
        $tint = $this->toFloatOrNull($node->getAttribute('StrokeTint'));
        if ($source === '' || $source === 'n') {
            $style = $this->resolveObjectStyleRecursive((string) ($node->getAttribute('AppliedObjectStyle') ?: $node->getAttribute('AppliedGraphicObjectStyle')), $resourceMaps['object_styles'] ?? []);
            $source = trim((string) ($style['StrokeColor'] ?? ''));
            $tint ??= $this->toFloatOrNull($style['StrokeTint'] ?? null);
        }
        $hex = $this->resolveColorRefToHex($source, $resourceMaps['colors'] ?? []);
        return $hex ? $this->applyTintToHex($hex, $tint) : null;
    }
    private function applyTintToHex(string $hex, ?float $tint): string
    {
        if ($tint === null || $tint < 0 || $tint >= 100) return $hex;
        $t = max(0.0, min(100.0, $tint)) / 100.0;
        $h = ltrim($hex, '#');
        if (strlen($h) !== 6) return $hex;
        $r = hexdec(substr($h, 0, 2)); $g = hexdec(substr($h, 2, 2)); $b = hexdec(substr($h, 4, 2));
        $r = (int) round((255 * (1 - $t)) + ($r * $t));
        $g = (int) round((255 * (1 - $t)) + ($g * $t));
        $b = (int) round((255 * (1 - $t)) + ($b * $t));
        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }
    private function resolveObjectOpacity(DOMElement $node): float
    {
        $value = $this->toFloatOrNull($node->getAttribute('Opacity')) ?? 100.0;
        return max(0.0, min(1.0, $value > 1 ? $value / 100 : $value));
    }
    private function resolveColorRefToHex(?string $colorRef, array $colors): ?string
    {
        $ref = trim((string) $colorRef);
        if ($ref === '' || $ref === 'n') return null;
        if ($ref === 'Color/Paper') return '#FFFFFF';
        if ($ref === 'Color/Black') return '#000000';
        if ($ref === 'Color/Gray') return $colors[$ref] ?? '#F0F0F0';
        if ($ref === 'Color/Placeholder Images') return $colors[$ref] ?? '#CCCCCC';
        if (isset($colors[$ref])) return $colors[$ref];
        if (str_starts_with($ref, 'Color/') && isset($colors['Color/'.basename($ref)])) return $colors['Color/'.basename($ref)];
        return null;
    }
    private function resolveObjectStyleRecursive(string $styleSelf, array $styles, array $visited = []): array
    {
        $styleSelf = trim($styleSelf);
        if ($styleSelf === '' || $styleSelf === 'n' || isset($visited[$styleSelf]) || !isset($styles[$styleSelf])) return [];
        $visited[$styleSelf] = true;
        $current = $styles[$styleSelf];
        $base = $this->resolveObjectStyleRecursive((string) ($current['BasedOn'] ?? ''), $styles, $visited);
        foreach (['FillColor','StrokeColor','FillTint','StrokeTint','StrokeWeight','Opacity','TransparencySetting'] as $key) {
            $v = trim((string) ($current[$key] ?? ''));
            if ($v !== '') $base[$key] = $v;
        }
        return $base;
    }
    private function resolveObjectVisualStyle(DOMXPath $xp, DOMElement $node, array $resourceMaps): array
    {
        $appliedObjectStyle = (string) $node->getAttribute('AppliedObjectStyle');
        $appliedGraphicObjectStyle = (string) $node->getAttribute('AppliedGraphicObjectStyle');
        $style = $this->resolveObjectStyleRecursive((string) ($appliedObjectStyle ?: $appliedGraphicObjectStyle), $resourceMaps['object_styles'] ?? []);
        $fillSource = $this->readStyleValueFromNode($xp, $node, 'FillColor') ?: ($style['FillColor'] ?? '');
        $strokeSource = $this->readStyleValueFromNode($xp, $node, 'StrokeColor') ?: ($style['StrokeColor'] ?? '');
        $fillTint = $this->toFloatOrNull($this->readStyleValueFromNode($xp, $node, 'FillTint') ?: ($style['FillTint'] ?? null));
        $strokeTint = $this->toFloatOrNull($this->readStyleValueFromNode($xp, $node, 'StrokeTint') ?: ($style['StrokeTint'] ?? null));
        $strokeWidth = $this->toFloatOrNull($this->readStyleValueFromNode($xp, $node, 'StrokeWeight') ?: ($style['StrokeWeight'] ?? null)) ?? 1.0;
        $fillHex = $this->resolveColorRefToHex($fillSource, $resourceMaps['colors'] ?? []);
        $strokeHex = $this->resolveColorRefToHex($strokeSource, $resourceMaps['colors'] ?? []);
        $opacity = $this->toFloatOrNull($this->readStyleValueFromNode($xp, $node, 'Opacity') ?: ($style['Opacity'] ?? null));
        $opacity = $opacity === null ? $this->resolveObjectOpacity($node) : max(0.0, min(1.0, $opacity > 1 ? $opacity / 100 : $opacity));
        $finalFillColor = $fillHex ? $this->applyTintToHex($fillHex, $fillTint) : null;
        $finalStrokeColor = $strokeHex ? $this->applyTintToHex($strokeHex, $strokeTint) : null;

        return [
            'fill_color' => $finalFillColor,
            'stroke_color' => $finalStrokeColor,
            'stroke_width' => $strokeWidth,
            'opacity' => $opacity,
            'source_fill_color' => $fillSource !== '' ? $fillSource : null,
            'source_stroke_color' => $strokeSource !== '' ? $strokeSource : null,
            'fill_tint' => $fillTint,
            'stroke_tint' => $strokeTint,
            'base_fill_color_before_tint' => $fillHex,
            'base_stroke_color_before_tint' => $strokeHex,
            'final_fill_color' => $finalFillColor,
            'final_stroke_color' => $finalStrokeColor,
            'applied_object_style' => $appliedObjectStyle ?: null,
            'applied_graphic_object_style' => $appliedGraphicObjectStyle ?: null,
        ];
    }

    private function resolveCanvasSizeFromDesignSize(?string $size): array { $s=strtoupper((string)$size); if(str_contains($s,'10X10')||str_contains($s,'20X20')) return [2000,2000]; if(str_contains($s,'20X30')) return [2000,3000]; if(str_contains($s,'30X20')) return [3000,2000]; return [2000,2000]; }
    private function withExtractedIdml(PhotobookContributorDesign $design, ?string $absoluteIdmlPath, callable $callback): mixed { $relativePath=$this->normalizePublicPath($design->package_idml_file ?: $design->idml_file); $realPath=$absoluteIdmlPath ?: ($relativePath ? Storage::disk('public')->path($relativePath) : null); if(!$realPath || !is_file($realPath)) throw new RuntimeException('File IDML tidak ditemukan di storage public.'); $tmpBase=storage_path('app/tmp/photobook/idml'); if(!is_dir($tmpBase)) mkdir($tmpBase,0775,true); $tmpDir=$tmpBase.'/design-'.$design->id.'-'.uniqid('',true); mkdir($tmpDir,0775,true); try{$zip=new ZipArchive(); if($zip->open($realPath)!==true) throw new RuntimeException('File IDML tidak valid atau corrupt'); $zip->extractTo($tmpDir); $zip->close(); return $callback($tmpDir,$relativePath ?: basename($realPath)); } finally { $this->deleteDirectory($tmpDir);} }
    private function resolveFiles(string $tmpDir, array $relativeFiles, string $fallbackGlob): array { $paths=[]; foreach($relativeFiles as $r){$f=$tmpDir.'/'.ltrim($r,'/'); if(is_file($f))$paths[]=$f;} if(empty($paths)) $paths=glob($tmpDir.'/'.$fallbackGlob) ?: []; natsort($paths); return array_values($paths); }
    private function normalizePublicPath(?string $path): ?string { if(empty($path)) return null; $n=trim($path); $n=preg_replace('#^https?://[^/]+/#','',$n); $n=preg_replace('#^/?public/storage/#','',$n); $n=preg_replace('#^/?storage/app/public/#','',$n); $n=preg_replace('#^/?storage/#','',$n); return ltrim((string)$n,'/'); }
    private function deleteDirectory(string $directory): void { if(!is_dir($directory)) return; foreach(scandir($directory) ?: [] as $i){ if(in_array($i,['.','..'],true)) continue; $p=$directory.'/'.$i; is_dir($p)?$this->deleteDirectory($p):@unlink($p);} @rmdir($directory); }
    private function replacePageNumberVariable(string $text, int $pageNumber): string {
        return preg_replace('/<\?\s*ACE\s*18\s*\?>/i', (string) $pageNumber, $text) ?? $text;
    }
    private function readAppliedMasterMap(array $spreadFiles, array &$debug = []): array { $out=[]; foreach($spreadFiles as $f){ $d=new DOMDocument(); $d->load($f); $x=new DOMXPath($d); foreach(($x->query('//*[local-name()="Page"]')?:[]) as $p){ if(!$p instanceof DOMElement) continue; $n=(int)$p->getAttribute('Name'); $self=trim((string)$p->getAttribute('Self')); $name=trim((string)$p->getAttribute('Name')); $m=trim((string)$p->getAttribute('AppliedMaster')); $transform=$this->parseTransform($p->getAttribute('ItemTransform')); $side=($transform['tx'] < 0) ? 'left' : 'right'; $debug[$n]=['spread_file'=>basename($f),'page_number'=>$n,'page_self'=>$self,'page_name'=>$name,'applied_master'=>$m,'page_side'=>$side,'page_item_transform'=>$p->getAttribute('ItemTransform')]; if($n>0&&$m!==''&&$m!=='n') $out[$n]=$m; }} return $out; }
    private function buildMasterSpreadCatalog(array $masterSpreadFiles, array $storyMap, array $resourceMaps, int $cw, int $ch, array &$stats, ?string $tmpDir, ?PhotobookContributorDesign $design, array &$debugSpreads, bool $debug = false): array
    {
        $entries = [];
        $debugRows = [];

        foreach ($masterSpreadFiles as $masterSpreadFile) {
            $this->logMasterDebug($debug, 'IDML MASTER DEBUG catalog file start', [
                'file' => $masterSpreadFile,
                'exists' => is_file($masterSpreadFile),
                'size' => is_file($masterSpreadFile) ? filesize($masterSpreadFile) : null,
            ]);

            $parsed = $this->parseSpread($masterSpreadFile, $cw, $ch, $storyMap, $resourceMaps, true, $stats, true, null, $tmpDir, $design);
            $debugSpreads[] = $parsed['debug'];

            $dom = new DOMDocument();
            $dom->load($masterSpreadFile);
            $xp = new DOMXPath($dom);

            $masterSpreadNode = null;
            foreach (($xp->query('//*[local-name()="MasterSpread"]') ?: []) as $candidate) {
                if (!$candidate instanceof \DOMElement) {
                    continue;
                }

                $self = trim((string) $candidate->getAttribute('Self'));
                if ($self !== '') {
                    $masterSpreadNode = $candidate;
                    break;
                }
            }
            $this->logMasterDebug($debug, 'IDML MASTER DEBUG master node', [
                'found' => $masterSpreadNode instanceof \DOMElement,
                'node_name' => $masterSpreadNode instanceof \DOMElement ? $masterSpreadNode->nodeName : null,
                'self' => $masterSpreadNode instanceof \DOMElement ? $masterSpreadNode->getAttribute('Self') : null,
                'name' => $masterSpreadNode instanceof \DOMElement ? $masterSpreadNode->getAttribute('Name') : null,
                'page_count' => $masterSpreadNode instanceof \DOMElement ? $masterSpreadNode->getAttribute('PageCount') : null,
            ]);

            if (!$masterSpreadNode instanceof DOMElement) {
                $root = $dom->documentElement;
                if ($root instanceof \DOMElement && $root->localName === 'MasterSpread' && trim((string) $root->getAttribute('Self')) !== '') {
                    $masterSpreadNode = $root;
                }
                if (!$masterSpreadNode instanceof DOMElement) {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: master spread node missing after fallback', [
                        'file' => $masterSpreadFile,
                        'document_element' => $root instanceof DOMElement ? $root->nodeName : null,
                    ]);
                    continue;
                }
            }

            $masterSpreadSelf = trim((string) $masterSpreadNode->getAttribute('Self'));
            $masterSpreadName = trim((string) $masterSpreadNode->getAttribute('Name'));
            $spreadPageCount = trim((string) $masterSpreadNode->getAttribute('PageCount'));

            $masterPageBounds = [];
            $entriesBySide = [];
            $pageNodes = $xp->query('./*[local-name()="Page"]', $masterSpreadNode);
            $this->logMasterDebug($debug, 'IDML MASTER DEBUG master pages', [
                'count' => $pageNodes?->length ?? 0,
            ]);

            foreach (($pageNodes ?: []) as $pageNode) {
                if (!$pageNode instanceof DOMElement) {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: page node invalid type', ['file' => $masterSpreadFile]);
                    continue;
                }

                $transform = $this->parseTransform($pageNode->getAttribute('ItemTransform'));
                $b = $this->boundsFromGeometric($pageNode->getAttribute('GeometricBounds'), $transform);
                if (!is_array($b)) {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: page bounds invalid', [
                        'page_self' => $pageNode->getAttribute('Self'),
                        'geometric' => $pageNode->getAttribute('GeometricBounds'),
                        'transform' => $pageNode->getAttribute('ItemTransform'),
                    ]);
                    continue;
                }

                $tx = (float) ($transform['tx'] ?? 0);
                $side = $tx < 0 ? 'left' : 'right';
                $pageSelf = trim((string) $pageNode->getAttribute('Self'));
                $pageName = trim((string) $pageNode->getAttribute('Name'));

                $this->logMasterDebug($debug, 'IDML MASTER DEBUG master page detail', [
                    'page_self' => $pageSelf,
                    'page_name' => $pageName,
                    'item_transform' => $pageNode->getAttribute('ItemTransform'),
                    'geometric_bounds' => $pageNode->getAttribute('GeometricBounds'),
                    'side' => $side,
                ]);

                $masterPageBounds[$side] = [
                    'page_number' => 0,
                    'source_page_self' => $pageSelf,
                    'page_self' => $pageSelf,
                    'page_name' => $pageName,
                    'side' => $side,
                    'min_x' => $b['minX'],
                    'min_y' => $b['minY'],
                    'max_x' => $b['maxX'],
                    'max_y' => $b['maxY'],
                    'width' => $b['maxX'] - $b['minX'],
                    'height' => $b['maxY'] - $b['minY'],
                ];
                if (($masterPageBounds[$side]['width'] ?? 0) <= 0 || ($masterPageBounds[$side]['height'] ?? 0) <= 0) {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG invalid master page bounds', [
                        'side' => $side,
                        'bounds' => $masterPageBounds[$side],
                    ]);
                    continue;
                }

                $entriesBySide[$side] = [
                    'master_spread_file' => basename($masterSpreadFile),
                    'source_spread' => 'MasterSpreads/' . basename($masterSpreadFile),
                    'master_spread_self' => $masterSpreadSelf,
                    'master_spread_id' => $masterSpreadSelf,
                    'self' => $masterSpreadSelf,
                    'master_spread_name' => $masterSpreadName,
                    'master_spread_page_count' => $spreadPageCount,
                    'master_page_self' => $pageSelf,
                    'master_page_name' => $pageName,
                    'master_page_side' => $side,
                    'side' => $side,
                    'texts' => [],
                ];
            }
            $this->logMasterDebug($debug, 'IDML MASTER DEBUG master page bounds detail', [
                'bounds' => $masterPageBounds,
            ]);

            $textFrameNodes = $xp->query('.//*[local-name()="TextFrame"]', $masterSpreadNode);
            $this->logMasterDebug($debug, 'IDML MASTER DEBUG master textframes', [
                'count' => $textFrameNodes?->length ?? 0,
            ]);

            foreach (($textFrameNodes ?: []) as $textFrameNode) {
                if (!$textFrameNode instanceof DOMElement) {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: textframe node invalid type', ['file' => $masterSpreadFile]);
                    continue;
                }

                $storyId = trim((string) $textFrameNode->getAttribute('ParentStory'));
                if ($storyId === '') {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: story kosong', ['textframe_self' => $textFrameNode->getAttribute('Self')]);
                    continue;
                }

                $story = $storyMap[$storyId] ?? null;
                $text = trim((string) ($story['text'] ?? ''));
                $storyFound = is_array($story);
                if ($text === '') {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: story kosong', [
                        'textframe_self' => $textFrameNode->getAttribute('Self'),
                        'story_id' => $storyId,
                        'story_found' => $storyFound,
                    ]);
                    continue;
                }
                if (in_array($textFrameNode->getAttribute('Self'), ['u525', 'u56d'], true) && $text === '-  -') {
                    $text = '- {pageNumber} -';
                }
                if (str_contains($text, '<?ACE 18?>')) {
                    $text = preg_replace('/<\?\s*ACE\s*18\s*\?>/i', '{pageNumber}', $text) ?? $text;
                }

                $obj = $this->objectBounds($xp, $textFrameNode);
                if (!$obj || empty($obj['bounds'])) {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: objectBounds gagal', [
                        'textframe_self' => $textFrameNode->getAttribute('Self'),
                        'story_id' => $storyId,
                    ]);
                    continue;
                }

                $rawBounds = $obj['bounds'];
                $centerX = (($rawBounds['minX'] ?? 0) + ($rawBounds['maxX'] ?? 0)) / 2.0;
                $targetSide = $centerX < 0 ? 'left' : 'right';

                $this->logMasterDebug($debug, 'IDML MASTER DEBUG master textframe detail', [
                    'self' => $textFrameNode->getAttribute('Self'),
                    'parent_story' => $storyId,
                    'story_found' => $storyFound,
                    'text' => $text,
                    'raw_bounds' => $rawBounds,
                    'centerX' => $centerX,
                    'targetSide' => $targetSide,
                ]);

                $targetPageBounds = $masterPageBounds[$targetSide] ?? null;
                if (!is_array($targetPageBounds)) {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: target page bounds tidak ketemu', [
                        'target_side' => $targetSide,
                        'available_sides' => array_keys($masterPageBounds),
                    ]);
                    continue;
                }
                if (! isset($targetPageBounds['width'], $targetPageBounds['height'])) {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: target page bounds incomplete', [
                        'target_side' => $targetSide,
                        'target_page_bounds' => $targetPageBounds,
                    ]);
                    continue;
                }

                $relativeBounds = [
                    'minX' => $rawBounds['minX'] - $targetPageBounds['min_x'],
                    'minY' => $rawBounds['minY'] - $targetPageBounds['min_y'],
                    'maxX' => $rawBounds['maxX'] - $targetPageBounds['min_x'],
                    'maxY' => $rawBounds['maxY'] - $targetPageBounds['min_y'],
                ];
                $scaled = $this->scaleBoundsToCanvas($relativeBounds, $targetPageBounds, $cw, $ch);
                if (!is_array($scaled) || !isset($scaled['x'], $scaled['y'], $scaled['width'], $scaled['height'])) {
                    $this->logMasterDebug($debug, 'IDML MASTER DEBUG continue: scaled bounds invalid', [
                        'textframe_self' => $textFrameNode->getAttribute('Self'),
                        'target_side' => $targetSide,
                        'scaled' => $scaled,
                    ]);
                    continue;
                }

                $textLayer = [
                    'id' => 'idml_master_text_' . $textFrameNode->getAttribute('Self'),
                    'type' => 'text',
                    'x' => (int) round($scaled['x']),
                    'y' => (int) round($scaled['y']),
                    'width' => (int) round($scaled['width']),
                    'height' => (int) round($scaled['height']),
                    'rotation' => $this->rotationFromTransform($obj['transform'] ?? []),
                    'text' => $text,
                    'content' => $text,
                    'editable' => true,
                    'source_story' => $storyId,
                    'source_object_id' => $textFrameNode->getAttribute('Self'),
                    'source_object' => 'TextFrame',
                    'style' => $story['style'] ?? [],
                    'meta' => [
                        'from_master_page' => true,
                        'is_master_page_item' => true,
                        'master_spread_id' => $masterSpreadSelf,
                        'master_page_self' => $targetPageBounds['page_self'],
                        'master_object_id' => $textFrameNode->getAttribute('Self'),
                        'source_spread' => 'MasterSpreads/' . basename($masterSpreadFile),
                        'raw_bounds' => $rawBounds,
                        'raw_item_transform' => $textFrameNode->getAttribute('ItemTransform'),
                        'source_story' => $storyId,
                        'source_object_id' => $textFrameNode->getAttribute('Self'),
                    ],
                ];

                if (!isset($entriesBySide[$targetSide])) {
                    $entriesBySide[$targetSide] = [
                        'master_spread_file' => basename($masterSpreadFile),
                        'source_spread' => 'MasterSpreads/' . basename($masterSpreadFile),
                        'master_spread_self' => $masterSpreadSelf,
                        'master_spread_id' => $masterSpreadSelf,
                        'self' => $masterSpreadSelf,
                        'master_spread_name' => $masterSpreadName,
                        'master_spread_page_count' => $spreadPageCount,
                        'master_page_self' => $targetPageBounds['page_self'] ?? null,
                        'master_page_name' => $targetPageBounds['page_name'] ?? null,
                        'master_page_side' => $targetSide,
                        'side' => $targetSide,
                        'texts' => [],
                    ];
                }

                $entriesBySide[$targetSide]['texts'][] = $textLayer;
            }

            $entries = array_merge($entries, array_values($entriesBySide));

            foreach (array_values($entriesBySide) as $entry) {
                $texts = array_values($entry['texts'] ?? []);
                $preview = array_values(array_filter(array_map(fn($t) => mb_substr(trim((string) ($t['text'] ?? '')), 0, 80), $texts)));
                $debugRows[] = [
                    'master_spread_file' => $entry['master_spread_file'] ?? basename($masterSpreadFile),
                    'master_spread_self' => $entry['master_spread_self'] ?? $masterSpreadSelf,
                    'master_spread_name' => $entry['master_spread_name'] ?? $masterSpreadName,
                    'master_spread_page_count' => $entry['master_spread_page_count'] ?? $spreadPageCount,
                    'master_page_self' => $entry['master_page_self'] ?? null,
                    'master_page_name' => $entry['master_page_name'] ?? null,
                    'master_page_side' => $entry['master_page_side'] ?? null,
                    'master_text_frame_count' => count($texts),
                    'master_text_preview' => $preview,
                    'master_texts' => $preview,
                ];
            }
        }

        $this->logMasterDebug($debug, 'IDML MASTER DEBUG catalog entries detail', [
            'entries' => array_map(fn($e) => [
                'master_spread_self' => $e['master_spread_self'] ?? null,
                'master_page_self' => $e['master_page_self'] ?? null,
                'master_page_side' => $e['master_page_side'] ?? null,
                'texts_count' => count($e['texts'] ?? []),
                'texts' => array_map(fn($t) => [
                    'source_object_id' => $t['source_object_id'] ?? null,
                    'source_story' => $t['source_story'] ?? null,
                    'text' => $t['text'] ?? null,
                ], $e['texts'] ?? []),
            ], $entries),
        ]);

        return [
            'entries' => $entries,
            'debug' => $debugRows,
        ];
    }

    private function logMasterDebug(bool $debug, string $message, array $context = []): void
    {
        if ($debug) {
            Log::debug($message, $context);
        }
    }

    private function buildMasterAliasMap(array $masterSpreadCatalog, array $refs, string $tmpDir): array { $aliases=[]; foreach(($masterSpreadCatalog['entries'] ?? []) as $e){ foreach(['master_spread_self','master_page_self','master_page_name','master_spread_file'] as $k){ $v=trim((string)($e[$k] ?? '')); if($v!=='') $aliases[$v][]=$e; } } foreach(($refs['master_spreads'] ?? []) as $p){ $base=basename((string)$p); foreach(($masterSpreadCatalog['entries'] ?? []) as $e){ if(trim((string)($e['master_spread_file'] ?? ''))===$base){ $aliases[$p][]=$e; $aliases[$base][]=$e; } } } return $aliases; }
    private function resolveMatchedMasterPages(string $appliedMasterRef, array $masterSpreadCatalog, array $masterAliases = [], ?string $targetSide = null): array { $ref=trim($appliedMasterRef); if($ref===''||$ref==='n') return []; $entries=$masterSpreadCatalog['entries'] ?? []; if(isset($masterAliases[$ref])) $entries=array_values($masterAliases[$ref]); $refBase=basename(parse_url($ref, PHP_URL_PATH) ?: $ref); if(isset($masterAliases[$refBase])) $entries=array_values($masterAliases[$refBase]); if(empty($entries)){$entries=array_values(array_filter(($masterSpreadCatalog['entries'] ?? []), fn($e)=>in_array($ref,[trim((string)($e['master_spread_self'] ?? '')),trim((string)($e['master_page_self'] ?? '')),trim((string)($e['master_page_name'] ?? '')),trim((string)($e['master_spread_file'] ?? ''))], true)));} if(empty($entries)){$entries=array_values(array_filter(($masterSpreadCatalog['entries'] ?? []), fn($e)=>str_contains((string)($e['master_spread_self'] ?? ''),$ref)||str_contains((string)($e['master_page_self'] ?? ''),$ref)||str_contains((string)($e['master_page_name'] ?? ''),$ref)||str_contains((string)($e['master_spread_file'] ?? ''),$refBase)));} if($targetSide){$sideMatched=array_values(array_filter($entries, fn($e)=>(string)($e['master_page_side'] ?? '')===$targetSide)); if(!empty($sideMatched)) return $sideMatched;} return $entries; }
    private function resolveImageLinkMetadata(DOMXPath $xp, DOMElement $node, ?string $tmpDir, ?PhotobookContributorDesign $design): array
    {
        $link = $xp->query('.//*[local-name()="Link"]', $node)->item(0);
        if (! $link instanceof DOMElement) {
            return [
                'image_url' => null, 'original_image_url' => null, 'asset_url' => null, 'media_url' => null, 'preview_url' => null,
                'meta' => ['image_missing' => true, 'reason' => 'no_link_in_idml'],
            ];
        }

        $uri = trim((string) $link->getAttribute('LinkResourceURI'));
        $decoded = rawurldecode($uri);
        $decoded = urldecode($decoded);
        $filename = basename(parse_url($decoded, PHP_URL_PATH) ?: $decoded);
        $meta = [
            'link_resource_uri' => $uri,
            'linked_filename' => $filename,
            'expected_link_path' => 'Links/'.$filename,
            'package_links_path' => $design?->package_links_path,
        ];

        if ($filename === '' || ! $design) {
            return [
                'image_url' => null, 'original_image_url' => null, 'asset_url' => null, 'media_url' => null, 'preview_url' => null,
                'meta' => array_merge($meta, ['image_missing' => true, 'reason' => 'linked_file_not_packaged']),
            ];
        }

        $candidate = $this->findLinkedAssetCandidate($tmpDir, $design, $filename);
        if (! $candidate) {
            return [
                'image_url' => null, 'original_image_url' => null, 'asset_url' => null, 'media_url' => null, 'preview_url' => null,
                'meta' => array_merge($meta, ['image_missing' => true, 'reason' => 'linked_file_not_packaged']),
            ];
        }

        $dest = "photobook/contributors/{$design->contributor_id}/designs/{$design->id}/linked-assets/".$filename;
        Storage::disk('public')->put($dest, file_get_contents($candidate['path']));
        $url = asset('storage/'.$dest);

        return [
            'image_url' => $url, 'original_image_url' => $url, 'asset_url' => $url, 'media_url' => $url, 'preview_url' => $url,
            'meta' => array_merge($meta, [
                'image_missing' => false,
                'reason' => null,
                'resolved_from' => $candidate['resolved_from'],
                'resolved_source_path' => $candidate['relative_hint'] ?? $candidate['path'],
            ]),
        ];
    }

    private function findLinkedAssetCandidate(?string $tmpDir, ?PhotobookContributorDesign $design, string $filename): ?array
    {
        if ($tmpDir) {
            $idmlPath = rtrim($tmpDir, '/').'/Links/'.$filename;
            if (is_file($idmlPath)) {
                return [
                    'path' => $idmlPath,
                    'resolved_from' => 'idml_internal_links',
                    'relative_hint' => 'Links/'.$filename,
                ];
            }
        }

        $packageLinksPath = trim((string) ($design?->package_links_path ?? ''), '/');
        if ($packageLinksPath === '') {
            return null;
        }

        $baseDir = Storage::disk('public')->path($packageLinksPath);
        if (! is_dir($baseDir)) {
            return null;
        }

        $packageDirect = rtrim($baseDir, '/').'/'.$filename;
        if (is_file($packageDirect)) {
            return [
                'path' => $packageDirect,
                'resolved_from' => 'package_links_path',
                'relative_hint' => $packageLinksPath.'/'.$filename,
            ];
        }

        $recursive = $this->findFileRecursiveByBasename($baseDir, $filename);
        if (! $recursive) {
            return null;
        }

        $relative = ltrim(str_replace(rtrim($baseDir, '/'), '', $recursive), '/');

        return [
            'path' => $recursive,
            'resolved_from' => 'package_links_path',
            'relative_hint' => $packageLinksPath.($relative !== '' ? '/'.$relative : ''),
        ];
    }

    private function findFileRecursiveByBasename(string $directory, string $filename): ?string
    {
        if (! is_dir($directory)) {
            return null;
        }

        $stack = [$directory];
        $insensitiveMatches = [];
        $targetLower = mb_strtolower($filename);

        while (! empty($stack)) {
            $current = array_pop($stack);
            $entries = scandir($current);
            if ($entries === false) {
                continue;
            }

            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $path = $current.DIRECTORY_SEPARATOR.$entry;
                if (is_dir($path)) {
                    $stack[] = $path;
                    continue;
                }
                if (! is_file($path)) {
                    continue;
                }
                if (basename($path) === $filename) {
                    return $path;
                }
                if (mb_strtolower(basename($path)) === $targetLower) {
                    $insensitiveMatches[] = $path;
                }
            }
        }

        return $insensitiveMatches[0] ?? null;
    }
}
