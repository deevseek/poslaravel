<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\IdmlLayoutParserService;
use Illuminate\Console\Command;

class ParsePhotobookIdmlSchemaCommand extends Command
{
    protected $signature = 'photobook:parse-idml-schema {--design=}';
    protected $description = 'Parse layout asli dari IDML lalu simpan ke design_schema';

    public function handle(IdmlLayoutParserService $parser): int
    {
        $designId = $this->option('design');
        if (! $designId) { $this->error('Gunakan --design=ID'); return self::FAILURE; }
        $design = PhotobookContributorDesign::find($designId);
        if (! $design) { $this->error('Design tidak ditemukan.'); return self::FAILURE; }
        if (empty($design->idml_file)) { $this->error('IDML tidak tersedia.'); return self::FAILURE; }

        try {
            $schema = $parser->parseToSchema($design);
            $design->design_schema = $schema;
            $design->design_schema_generated_at = now();
            $design->design_schema_version = '1.0';
            $design->design_schema_source = 'idml';
            $design->design_schema_parser_meta = $schema['meta'] ?? null;
            $design->save();
            $pages = collect($schema['pages'] ?? []);
            $frames = $pages->sum(fn($p)=>count($p['frames'] ?? []));
            $texts = $pages->sum(fn($p)=>count($p['texts'] ?? []));
            $this->info("IDML schema berhasil dibuat untuk design ID {$design->id}");
            $this->line('Source: idml');
            $this->line('Pages: '.$pages->count());
            $this->line('Photo frames: '.$frames);
            $this->line('Text frames: '.$texts);
            $this->line('Page size: '.($schema['page_width'] ?? 0).'x'.($schema['page_height'] ?? 0));
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Gagal parse IDML: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
