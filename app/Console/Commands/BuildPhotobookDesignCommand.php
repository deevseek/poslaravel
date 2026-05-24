<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\PhotobookDesignBuildPipelineService;
use Illuminate\Console\Command;

class BuildPhotobookDesignCommand extends Command
{
    protected $signature = 'photobook:build-design {--design=} {--force} {--all-pending}';
    protected $description = 'Build schema PhotoBook dari package desain (PDF preview + IDML parser)';

    public function handle(PhotobookDesignBuildPipelineService $pipeline): int
    {
        $force = (bool) $this->option('force');
        $allPending = (bool) $this->option('all-pending');
        $designId = $this->option('design');

        if (! $allPending && ! $designId) {
            $this->error('Gunakan --design=ID atau --all-pending.');
            return self::FAILURE;
        }

        $query = PhotobookContributorDesign::query();
        if ($allPending) {
            $query->whereIn('schema_status', ['pending', 'failed']);
        } else {
            $query->whereKey((int) $designId);
        }

        $designs = $query->get();
        if ($designs->isEmpty()) {
            $this->warn('Tidak ada desain yang diproses.');
            return self::SUCCESS;
        }

        $exit = self::SUCCESS;
        foreach ($designs as $design) {
            $design->update(['schema_status' => 'processing', 'schema_error' => null]);
            $result = $pipeline->build($design, $force);

            if ($result->schema_status !== 'ready') {
                $this->error('Build PhotoBook design gagal');
                $this->line('Design ID: '.$result->id);
                $this->line('Error: '.($result->schema_error ?? '-'));
                $exit = self::FAILURE;
                continue;
            }

            $pages = collect($result->design_schema['pages'] ?? []);
            $meta = (array) ($result->design_schema['meta'] ?? []);
            $photoFrames = $pages->sum(fn ($page) => count($page['frames'] ?? []));
            $textFrames = $pages->sum(fn ($page) => count($page['texts'] ?? []));
            $totalLayers = $pages->sum(fn ($page) => count($page['layers'] ?? []));
            $shapeLayers = $pages->sum(fn ($page) => collect($page['layers'] ?? [])->where('type', 'shape')->count());
            $lineLayers = $pages->sum(fn ($page) => collect($page['layers'] ?? [])->where('type', 'line')->count());

            $this->info('Build PhotoBook design berhasil');
            $this->line('Design ID: '.$result->id);
            $this->line('Source: '.($result->design_schema_source ?? '-'));
            $this->line('Preview pages: '.count($result->page_previews ?? []));
            $this->line('Schema pages: '.$pages->count());
            $this->line('Detected page size:');
            $this->line('- width: '.($result->design_schema['page_width'] ?? '-'));
            $this->line('- height: '.($result->design_schema['page_height'] ?? '-'));
            $this->line('- orientation: '.($result->design_schema['page_orientation'] ?? '-'));
            $this->line('- source: '.($result->design_schema['page_size_source'] ?? '-'));
            $this->line('Photo frames: '.$photoFrames);
            $this->line('Text frames: '.$textFrames);
            $this->line('Shape layers: '.$shapeLayers);
            $this->line('Line layers: '.$lineLayers);
            $firstPageLayers = (array) (($pages->first()['layers'] ?? []));
            $shapeSamples = collect($firstPageLayers)->where('type', 'shape')->take(5)->values();
            $lineSamples = collect($firstPageLayers)->where('type', 'line')->take(5)->values();
            $this->line('Shape color samples page 1:');
            foreach ($shapeSamples as $sample) {
                $this->line(sprintf(
                    '- %s fill=%s stroke=%s opacity=%s source_fill=%s fill_tint=%s',
                    (string) ($sample['id'] ?? '-'),
                    (string) (($sample['fill_color'] ?? 'null')),
                    (string) (($sample['stroke_color'] ?? 'null')),
                    (string) (($sample['opacity'] ?? 1)),
                    (string) (data_get($sample, 'meta.source_fill_color') ?? 'null'),
                    (string) (data_get($sample, 'meta.fill_tint') ?? 'null'),
                ));
            }
            $this->line('Line samples page 1:');
            foreach ($lineSamples as $sample) {
                $this->line(sprintf(
                    '- %s stroke=%s width=%s opacity=%s source_stroke=%s',
                    (string) ($sample['id'] ?? '-'),
                    (string) (($sample['stroke_color'] ?? 'null')),
                    (string) (($sample['stroke_width'] ?? 'null')),
                    (string) (($sample['opacity'] ?? 1)),
                    (string) (data_get($sample, 'meta.source_stroke_color') ?? 'null'),
                ));
            }
            foreach ($pages as $page) {
                $pageNo = (int) ($page['page_number'] ?? 0);
                $this->line(sprintf(
                    'Page %d => frames_count: %d, text_frames_count: %d, layers_count: %d',
                    $pageNo,
                    count($page['frames'] ?? []),
                    count($page['texts'] ?? []),
                    count($page['layers'] ?? []),
                ));
            }
            $this->line('Total layers saved: '.$totalLayers);
            $this->line('Stories detected: '.(int) ($meta['stories_detected'] ?? 0));
            $this->line('Stories with content: '.(int) ($meta['stories_with_content'] ?? 0));
            $this->line('TextFrame raw scanned: '.(int) ($meta['raw_text_frames_scanned'] ?? 0));
            $this->line('TextFrame accepted: '.(int) ($meta['text_frames_accepted'] ?? 0));
            $this->line('TextFrame rejected count: '.count((array) ($meta['rejected_text_frames'] ?? [])));
            $this->line('Master spreads detected: '.(int) ($meta['master_spreads_detected'] ?? 0));
            $this->line('Master text applied count: '.(int) ($meta['master_text_applied_count'] ?? 0));
            $this->line('Linked images found: '.(int) ($meta['linked_images_found'] ?? 0));
            $this->line('Linked images missing: '.(int) ($meta['linked_images_missing'] ?? 0));
            $this->line('Clean editor backgrounds: '.($meta['clean_background_status'] ?? 'failed'));
            $this->line('Clean editor pages: '.(int) ($meta['clean_background_pages_count'] ?? 0));
            $this->line('Clean editor renderer: '.($meta['clean_background_renderer'] ?? '-'));
            $this->line('Status: '.$result->schema_status);
        }

        return $exit;
    }
}
