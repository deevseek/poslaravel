<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\IdmlLayoutParserService;
use Illuminate\Console\Command;

class DebugPhotobookIdmlTextsCommand extends Command
{
    protected $signature = 'photobook:debug-idml-texts {--design=} {--show-points} {--include-rejected}';
    protected $description = 'Debug text frame extraction untuk parser IDML photobook';

    public function handle(IdmlLayoutParserService $parser): int
    {
        $design = PhotobookContributorDesign::find($this->option('design'));
        if (! $design) { $this->error('Design tidak ditemukan.'); return self::FAILURE; }
        $schema = $parser->parseToSchema($design, null, [], ['debug' => true]);
        $meta = $schema['meta'] ?? [];
        $rejected = $meta['rejected_text_frames'] ?? [];

        $this->line('IDML valid ZIP: yes');
        $this->line('Spreads XML: '.((int) ($meta['spreads_detected'] ?? 0)));
        $this->line('Pages detected from IDML: '.((int) ($meta['pages_detected_from_idml'] ?? 0)));
        $this->line('Preview pages count: '.((int) ($meta['preview_pages_count'] ?? 0)));
        $this->line('Final schema pages: '.((int) ($meta['final_pages_count'] ?? 0)));
        $this->line('Stories detected: '.((int) ($meta['stories_detected'] ?? 0)));
        $this->line('Stories with content: '.((int) ($meta['stories_with_content'] ?? 0)));
        $this->line('Raw text frames scanned: '.((int) ($meta['raw_text_frames_scanned'] ?? 0)));
        $this->line('Text frames with content: '.((int) ($meta['text_frames_with_content'] ?? 0)));
        $this->line('Text frames accepted final: '.((int) ($meta['text_frames_accepted_final'] ?? 0)));
        $this->line('Text frames rejected: '.count($rejected));
        $this->line('Text list:');
        foreach (($schema['pages'] ?? []) as $page) {
            foreach (($page['texts'] ?? []) as $text) {
                $ab = !empty($text['meta']['abnormal']) ? 'yes' : 'no';
                $meta = (array) ($text['meta'] ?? []);
                $source = $text['style']['source'] ?? [];
                $this->line(sprintf('Page %d story=%s object=%s text="%s" x=%d y=%d w=%d h=%d accepted=%s abnormal=%s', (int)$page['page_number'], (string)($text['source_story'] ?? '-'), (string)($text['source_object_id'] ?? '-'), str_replace("\n", ' ', substr((string)($text['text'] ?? ''),0,60)), (int)$text['x'], (int)$text['y'], (int)$text['width'], (int)$text['height'], 'yes', $ab));
                $this->line('  spread_file: '.($meta['spread_file'] ?? '-'));
                $this->line('  raw ItemTransform: '.($meta['raw_item_transform'] ?? '-'));
                $this->line('  raw geometric bounds: '.($meta['raw_geometric_bounds'] ?? '-'));
                $this->line('  mapped_page: '.json_encode($meta['mapped_page'] ?? null));
                $this->line('  partially_outside_page: '.json_encode($meta['partially_outside_page'] ?? null));
                $this->line('  visible_as_clipped_text: '.json_encode($meta['visible_as_clipped_text'] ?? null));
                $this->line('  AppliedParagraphStyle: '.($source['AppliedParagraphStyle'] ?? '-'));
                $this->line('  BasedOn chain: '.implode(' -> ', $source['BasedOnChain'] ?? []));
                $this->line('  AppliedFont resolved: '.($source['AppliedFont'] ?? '-'));
                $this->line('  FontStyle resolved: '.($source['FontStyle'] ?? '-'));
                $this->line('  PointSize resolved: '.json_encode($source['PointSize'] ?? null));
                $this->line('  FillColor resolved: '.($text['style']['color'] ?? '-').' (source '.($source['FillColor'] ?? '-').')');
                $this->line('  Justification resolved: '.($text['style']['text_align'] ?? '-').' (source '.($source['Justification'] ?? '-').')');
                $this->line('  Leading resolved: '.json_encode($source['Leading'] ?? null).' => lineHeight '.json_encode($text['style']['line_height'] ?? null));
                $this->line('  Tracking resolved: '.json_encode($source['Tracking'] ?? null).' => letterSpacing '.json_encode($text['style']['letter_spacing'] ?? null));
            }
        }

        if ($this->option('include-rejected')) {
            $this->line('TextFrame decision log:');
            foreach (($meta['text_frame_debug'] ?? []) as $item) {
                $this->line(json_encode($item, JSON_UNESCAPED_SLASHES));
            }
            $this->line('Rejected text frames:');
            foreach ($rejected as $item) {
                $this->line(json_encode($item, JSON_UNESCAPED_SLASHES));
            }
            $this->line('Debug abnormal text frames:');
            foreach (($meta['abnormal_text_frames'] ?? []) as $item) {
                $this->line(json_encode($item, JSON_UNESCAPED_SLASHES));
            }
        }

        $this->line('Stories with content but no accepted TextFrame:');
        foreach (($meta['stories_with_content_no_accepted_text_frame'] ?? []) as $item) {
            $this->line(json_encode($item, JSON_UNESCAPED_SLASHES));
        }
        return self::SUCCESS;
    }
}
