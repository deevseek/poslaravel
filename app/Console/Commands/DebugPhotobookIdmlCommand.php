<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\IdmlLayoutParserService;
use Illuminate\Console\Command;

class DebugPhotobookIdmlCommand extends Command
{
    protected $signature = 'photobook:debug-idml {--design=}';
    protected $description = 'Debug struktur object IDML untuk photobook';

    public function handle(IdmlLayoutParserService $parser): int
    {
        $design = PhotobookContributorDesign::find($this->option('design'));
        if (! $design) { $this->error('Design tidak ditemukan.'); return self::FAILURE; }

        $debug = $parser->debugIdml($design);
        $this->line('IDML Debug Design ID '.$design->id);
        $this->line('');
        $this->line('Files:');
        $this->line('- designmap.xml: '.($debug['has_designmap'] ? 'exists' : 'missing'));
        foreach ($debug['spread_files'] as $file) $this->line('- '.$file);
        $this->line('');

        foreach ($debug['spreads'] as $spread) {
            $this->line('Spread: Spreads/'.$spread['spread']);
            foreach (['Page','Rectangle','TextFrame','Image','Polygon','Oval','Group','GraphicLine'] as $k) $this->line($k.': '.($spread['counts'][$k] ?? 0));
            foreach (['Rectangle','TextFrame','Image'] as $kind) {
                foreach ($spread['samples'][$kind] as $i => $sample) {
                    $idx = $i + 1;
                    $this->line("[{$kind} #{$idx}]");
                    $this->line('Self: '.($sample['self'] ?: ''));
                    $this->line('Name: '.($sample['name'] ?: ''));
                    $this->line('Label: '.($sample['label'] ?: ''));
                    $this->line('ContentType: '.($sample['content_type'] ?: ''));
                    $this->line('ItemTransform: '.($sample['item_transform'] ?: ''));
                    $this->line('GeometricBounds: '.($sample['geometric_bounds'] ?: ''));
                    $this->line('Has Image Child: '.($sample['has_image_child'] ? 'yes' : 'no'));
                    $this->line('Has PathGeometry: '.($sample['has_path_geometry'] ? 'yes' : 'no'));
                }
            }
            $this->line('');
        }

        return self::SUCCESS;
    }
}
