<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\IdmlLayoutParserService;
use Illuminate\Console\Command;

class DebugPhotobookIdmlCommand extends Command
{
    protected $signature = 'photobook:debug-idml-layout {--design=} {--show-points} {--show-rejected} {--include-rejected}';
    protected $description = 'Debug layout extraction untuk parser IDML photobook';

    public function handle(IdmlLayoutParserService $parser): int
    {
        $design = PhotobookContributorDesign::find($this->option('design'));
        if (! $design) {
            $this->error('Design tidak ditemukan.');
            return self::FAILURE;
        }

        try {
            $schema = $parser->parseToSchema($design, null, [], ['debug' => true]);
            $pages = $schema['pages'] ?? [];
            $meta = $schema['meta'] ?? [];

            $this->line('IDML valid ZIP: yes');
            $this->line('Spreads XML: '.((int) ($meta['spreads_detected'] ?? 0)));
            $this->line('Inner spreads detected: '.((int) ($meta['inner_spreads_detected'] ?? 0)));
            $this->line('Inner spreads with PageCount: '.((int) ($meta['inner_spreads_with_pagecount'] ?? 0)));
            $this->line('Pages detected from IDML: '.((int) ($meta['pages_detected_from_idml'] ?? 0)));
            $this->line('Preview pages count: '.((int) ($meta['preview_pages_count'] ?? 0)));
            $this->line('Final schema pages: '.((int) ($meta['final_pages_count'] ?? count($pages))));
            $this->line('Graphic containers scanned:');
            $scanned = $meta['graphic_containers_scanned'] ?? [];
            $this->line('- Rectangle: '.((int) ($scanned['Rectangle'] ?? 0)));
            $this->line('- Polygon: '.((int) ($scanned['Polygon'] ?? 0)));
            $this->line('- Oval: '.((int) ($scanned['Oval'] ?? 0)));
            $this->line('Objects with Image child: '.((int) ($scanned['objects_with_image'] ?? 0)));
            $this->line('Photo frames accepted: '.((int) ($meta['photo_frames_accepted'] ?? ($scanned['accepted'] ?? 0))));
            $this->line('Text frames accepted final: '.((int) ($meta['text_frames_accepted_final'] ?? $meta['text_frames_accepted'] ?? 0)));
            $this->line('abnormal objects count: '.count($meta['abnormal_objects'] ?? []));
            $this->line('');
            $this->line('Frame list:');

            foreach ($pages as $page) {
                foreach (($page['frames'] ?? []) as $frame) {
                    $this->line(sprintf(
                        'Page %d %s %s accepted yes has_image_child %s x=%d y=%d w=%d h=%d',
                        (int) ($page['page_number'] ?? 0),
                        (string) ($frame['source_object'] ?? '-'),
                        (string) ($frame['source_object_id'] ?? '-'),
                        ! empty($frame['meta']['has_image_child']) ? 'yes' : 'no',
                        (int) ($frame['x'] ?? 0),
                        (int) ($frame['y'] ?? 0),
                        (int) ($frame['width'] ?? 0),
                        (int) ($frame['height'] ?? 0),
                    ));
                }
            }

            if ($this->option('show-rejected') || $this->option('include-rejected')) {
                $this->line('');
                $this->line('Rejected photo candidates:');
                foreach ((($meta['graphic_containers_scanned']['rejected'] ?? []) ?: []) as $rejected) {
                    $this->line(sprintf(
                        '%s %s page=%s has_image_child=%s style="%s" graphic_style="%s" label="%s" name="%s" script_label="%s" x=%s y=%s w=%s h=%s area=%s page_w=%s page_h=%s reason=%s spread=%s',
                        (string) ($rejected['object_type'] ?? 'Object'),
                        (string) ($rejected['object_self'] ?? '-'),
                        (string) ($rejected['page_number'] ?? '-'),
                        ! empty($rejected['has_image_child']) ? 'yes' : 'no',
                        (string) ($rejected['applied_object_style'] ?? ''),
                        (string) ($rejected['applied_graphic_object_style'] ?? ''),
                        (string) ($rejected['label'] ?? ''),
                        (string) ($rejected['name'] ?? ''),
                        (string) ($rejected['script_label'] ?? ''),
                        (string) ($rejected['x'] ?? '-'),
                        (string) ($rejected['y'] ?? '-'),
                        (string) ($rejected['width'] ?? '-'),
                        (string) ($rejected['height'] ?? '-'),
                        (string) ($rejected['area'] ?? '-'),
                        (string) ($rejected['page_width'] ?? '-'),
                        (string) ($rejected['page_height'] ?? '-'),
                        (string) ($rejected['rejection_reason'] ?? '-'),
                        (string) ($rejected['spread_file'] ?? '-'),
                    ));
                    if ($this->option('show-points')) {
                        $this->line('  geometric_bounds='.json_encode($rejected['geometric_bounds'] ?? null, JSON_UNESCAPED_SLASHES));
                        $this->line('  path_points='.json_encode($rejected['path_points'] ?? null, JSON_UNESCAPED_SLASHES));
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->error('IDML: invalid ZIP');
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
