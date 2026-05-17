<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotobookDesignSchemaService;
use Illuminate\Console\Command;

class GeneratePhotobookDesignSchemaCommand extends Command
{
    protected $signature = 'photobook:generate-design-schema {--design=} {--all}';

    protected $description = 'Generate default design schema untuk desain photobook contributor';

    public function handle(PhotobookDesignSchemaService $schemaService): int
    {
        $designId = $this->option('design');
        $all = (bool) $this->option('all');

        if (! $designId && ! $all) {
            $this->error('Gunakan --design=ID atau --all');
            return self::FAILURE;
        }

        $query = PhotobookContributorDesign::query()
            ->where('status', 'approved')
            ->whereNotNull('idml_file');

        if ($designId) {
            $query->whereKey($designId);
        }

        if (! $all && ! $designId) {
            $query->whereNull('design_schema');
        }

        if ($all) {
            $query->whereNull('design_schema');
        }

        $designs = $query->get();

        if ($designs->isEmpty()) {
            $this->warn('Tidak ada desain yang memenuhi kriteria.');
            return self::SUCCESS;
        }

        foreach ($designs as $design) {
            $saved = $schemaService->saveDefaultSchema($design);
            $schema = $saved->design_schema ?? [];
            $frames = collect($schema['pages'] ?? [])->sum(fn ($page) => count($page['frames'] ?? []));
            $this->info("Schema berhasil dibuat untuk design ID {$saved->id}");
            $this->line('Total pages: '.count($schema['pages'] ?? []));
            $this->line('Page size: '.($schema['page_width'] ?? 0).'x'.($schema['page_height'] ?? 0));
            $this->line('Frames: '.$frames);
        }

        return self::SUCCESS;
    }
}
