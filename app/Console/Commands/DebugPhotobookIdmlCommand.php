<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\IdmlLayoutParserService;
use Illuminate\Console\Command;

class DebugPhotobookIdmlCommand extends Command
{
    protected $signature = 'photobook:debug-idml-layout {--design=} {--show-points} {--show-rejected}';
    protected $description = 'Debug layout extraction untuk parser IDML photobook';

    public function handle(IdmlLayoutParserService $parser): int
    {
        $design = PhotobookContributorDesign::find($this->option('design'));
        if (! $design) {
            $this->error('Design tidak ditemukan.');
            return self::FAILURE;
        }

        try {
            $debug = $parser->debugIdml($design);
            $schema = $debug['schema'] ?? [];
            $pages = $schema['pages'] ?? [];
            $meta = $schema['meta'] ?? [];

            $this->line('IDML valid ZIP: yes');
            $this->line('Spreads XML: '.((int) ($meta['spreads_detected'] ?? 0)));
            $this->line('Inner spreads detected: '.((int) ($meta['inner_spreads_detected'] ?? 0)));
            $this->line('Inner spreads with PageCount: '.((int) ($meta['inner_spreads_with_pagecount'] ?? 0)));
            $this->line('Pages detected: '.((int) ($meta['final_pages_count'] ?? $meta['pages_detected'] ?? 0)));
            $this->line('Graphic containers scanned:');
            $scanned = $meta['graphic_containers_scanned'] ?? [];
            $this->line('- Rectangle: '.((int) ($scanned['Rectangle'] ?? 0)));
            $this->line('- Polygon: '.((int) ($scanned['Polygon'] ?? 0)));
            $this->line('- Oval: '.((int) ($scanned['Oval'] ?? 0)));
            $this->line('');
            $this->line('Objects with Image child: '.((int) ($scanned['objects_with_image'] ?? 0)));
            $this->line('Photo frames accepted: '.((int) ($meta['photo_frames_accepted'] ?? ($scanned['accepted'] ?? 0))));
            $this->line('Text frames accepted: '.((int) ($meta['text_frames_accepted'] ?? 0)));
            $this->line('abnormal objects count: '.count($meta['abnormal_objects'] ?? []));
            $this->line('');
            $this->line('Frame list:');

            foreach ($pages as $page) {
                foreach (($page['frames'] ?? []) as $frame) {
                    $line = sprintf(
                        'Page %d %s %s accepted yes has_image_child %s x=%d y=%d w=%d h=%d',
                        (int) ($page['page_number'] ?? 0),
                        (string) ($frame['source_object'] ?? '-'),
                        (string) ($frame['source_object_id'] ?? '-'),
                        ! empty($frame['meta']['has_image_child']) ? 'yes' : 'no',
                        (int) ($frame['x'] ?? 0),
                        (int) ($frame['y'] ?? 0),
                        (int) ($frame['width'] ?? 0),
                        (int) ($frame['height'] ?? 0),
                    );
                    $this->line($line);
                    if ($this->option('show-points') && ! empty($frame['polygon_points'])) {
                        $this->line('  points: '.json_encode($frame['polygon_points']));
                    }
                }
            }

            if ($this->option('show-rejected')) {
                $this->line('');
                $this->line('Rejected:');
                foreach ((($meta['graphic_containers_scanned']['rejected'] ?? []) ?: []) as $rejected) {
                    $this->line('- '.(($rejected['self'] ?? '-') . ' => ' . ($rejected['reason'] ?? 'unknown')));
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
