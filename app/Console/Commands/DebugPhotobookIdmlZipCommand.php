<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\IdmlLayoutParserService;
use Illuminate\Console\Command;

class DebugPhotobookIdmlZipCommand extends Command
{
    protected $signature = 'photobook:debug-idml-zip {--design=}';
    protected $description = 'Debug parser IDML ZIP untuk PhotoBook';

    public function handle(IdmlLayoutParserService $parser): int
    {
        $design = PhotobookContributorDesign::find($this->option('design'));
        if (! $design) {
            $this->error('Design tidak ditemukan.');
            return self::FAILURE;
        }

        try {
            $debug = $parser->debugIdml($design);
            $previewPages = count($design->page_previews ?? []);
            $schemaPages = (int) ($debug['pages_detected'] ?? 0);
            $finalPages = max($previewPages, $schemaPages);
            $source = $previewPages > 0 ? 'pdf' : ($schemaPages > 0 ? 'idml' : 'manual');

            $this->line('IDML ZIP: valid');
            $this->line('designmap.xml: '.(($debug['designmap_found'] ?? false) ? 'found' : 'missing'));
            $this->line('Spreads: '.((int) ($debug['spreads_count'] ?? 0)));
            $this->line('Stories: '.((int) ($debug['stories_count'] ?? 0)));
            $this->line('Pages from IDML: '.$schemaPages);
            $this->line('Photo frames: '.((int) ($debug['photo_frames_detected'] ?? 0)));
            $this->line('Text frames: '.((int) ($debug['text_frames_detected'] ?? 0)));
            $this->line('Duplicate skipped: '.((int) ($debug['duplicate_frames_skipped'] ?? 0)));
            $this->line('PDF preview pages: '.$previewPages);
            $this->line('Final total_pages: '.$finalPages);
            $this->line('Source: '.$source);
        } catch (\Throwable $e) {
            $this->error('IDML ZIP: invalid');
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
