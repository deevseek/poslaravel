<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\IdmlLayoutParserService;
use Illuminate\Console\Command;

class DebugPhotobookIdmlTextsCommand extends Command
{
    protected $signature = 'photobook:debug-idml-texts {--design=} {--show-points}';
    protected $description = 'Debug text frame extraction untuk parser IDML photobook';

    public function handle(IdmlLayoutParserService $parser): int
    {
        $design = PhotobookContributorDesign::find($this->option('design'));
        if (! $design) { $this->error('Design tidak ditemukan.'); return self::FAILURE; }
        $schema = $parser->parseToSchema($design, null, [], ['debug' => true, 'allow_out_of_bounds' => true]);
        $meta = $schema['meta'] ?? [];
        $this->line('IDML valid ZIP: yes');
        $this->line('Spreads XML: '.((int) ($meta['spreads_detected'] ?? 0)));
        $this->line('Pages detected: '.((int) ($meta['final_pages_count'] ?? $meta['pages_detected'] ?? 0)));
        $this->line('Stories detected: '.((int) ($meta['stories_detected'] ?? 0)));
        $this->line('Stories with content: '.((int) ($meta['stories_with_content'] ?? 0)));
        $this->line('Raw text frames scanned: '.((int) ($meta['raw_text_frames_scanned'] ?? 0)));
        $this->line('Text frames accepted: '.((int) ($meta['text_frames_accepted'] ?? 0)));
        $this->line('Rejected empty text frames: '.count(array_filter(($meta['rejected_text_frames'] ?? []), fn($r) => (($r['reason'] ?? '') === 'empty_text'))));
        $this->line('Text list:');
        foreach (($schema['pages'] ?? []) as $page) {
            foreach (($page['texts'] ?? []) as $text) {
                $ab = !empty($text['meta']['abnormal']) ? 'yes' : 'no';
                $this->line(sprintf('Page %d story=%s text="%s" x=%d y=%d w=%d h=%d accepted=%s abnormal=%s', (int)$page['page_number'], (string)($text['source_story'] ?? '-'), str_replace("\n", ' ', substr((string)($text['text'] ?? ''),0,60)), (int)$text['x'], (int)$text['y'], (int)$text['width'], (int)$text['height'], 'yes', $ab));
                if ($this->option('show-points')) {
                    $this->line('  spread_file='.($text['meta']['spread_file'] ?? '-').' text_frame_self='.($text['source_object_id'] ?? '-').' parent_story='.($text['source_story'] ?? '-'));
                    $this->line('  raw_bounds_spread='.json_encode($text['meta']['raw_bounds'] ?? []));
                    $this->line('  raw_path_points='.json_encode($text['meta']['raw_path_points'] ?? []));
                }
            }
        }
        return self::SUCCESS;
    }
}
