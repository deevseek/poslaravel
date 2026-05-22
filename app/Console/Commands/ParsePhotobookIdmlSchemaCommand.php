<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\IdmlLayoutParserService;
use Illuminate\Console\Command;

class ParsePhotobookIdmlSchemaCommand extends Command
{
    protected $signature = 'photobook:parse-idml-schema
                            {--design= : ID desain}
                            {--debug : Tampilkan debug parser}
                            {--force-empty : Izinkan schema kosong}
                            {--allow-out-of-bounds : Izinkan frame keluar batas halaman}';
    protected $description = 'Parse layout asli dari IDML lalu simpan ke design_schema';

    public function handle(IdmlLayoutParserService $parser): int
    {
        $designId = $this->option('design');
        $debug = (bool) $this->option('debug');
        $forceEmpty = (bool) $this->option('force-empty');
        $allowOutOfBounds = (bool) $this->option('allow-out-of-bounds');

        if (! $designId) { $this->error('Gunakan --design=ID'); return self::FAILURE; }
        $design = PhotobookContributorDesign::find($designId);
        if (! $design) { $this->error('Design tidak ditemukan.'); return self::FAILURE; }
        if (empty($design->idml_file)) { $this->error('IDML tidak tersedia.'); return self::FAILURE; }

        try {
            $schema = $parser->parseToSchema($design, null, [], ['debug' => $debug, 'allow_out_of_bounds' => $allowOutOfBounds]);
            $pages = collect($schema['pages'] ?? []);
            $frames = $pages->sum(fn($p)=>count($p['frames'] ?? []));
            $texts = $pages->sum(fn($p)=>count($p['texts'] ?? []));

            if ($debug) {
                foreach (($schema['meta']['spread_debug'] ?? []) as $spread) {
                    $this->line($spread['spread']);
                    $this->line('Pages detected: '.($spread['pages_detected'] ?? 0));
                    foreach (($spread['pages'] ?? []) as $page) {
                        $this->line(sprintf('Page %d bounds: x=%s y=%s width=%s height=%s', $page['page_number'] ?? 0, round($page['x'] ?? 0,2), round($page['y'] ?? 0,2), round($page['width'] ?? 0,2), round($page['height'] ?? 0,2)));
                    }
                    foreach (['Rectangle','Image','TextFrame','Polygon','Oval','Group','GraphicLine'] as $key) $this->line($key.': '.($spread['counts'][$key] ?? 0));
                    $this->line('Candidate frames: '.($spread['candidate_frames'] ?? 0));
                    $this->line('Accepted photo frames: '.($spread['accepted_frames'] ?? 0));
                    $this->line('Rejected: '.array_sum($spread['rejected'] ?? []));
                    if (! empty($spread['rejected'])) { $this->line('Rejected reasons:'); foreach ($spread['rejected'] as $reason => $count) $this->line('- '.$reason.' ('.$count.')'); }
                    $this->newLine();
                }
            }

            if ($frames === 0 && ! $forceEmpty) {
                $this->warn('Parser IDML tidak menemukan photo frame. Schema lama tidak diubah.');
                $this->line('Jalankan php artisan photobook:debug-idml --design=1 untuk melihat struktur object.');
                return self::FAILURE;
            }

            $design->design_schema = $schema;
            $design->design_schema_generated_at = now();
            $design->design_schema_version = '1.0';
            $design->design_schema_source = 'idml';
            $design->design_schema_parser_meta = $schema['meta'] ?? null;
            $design->save();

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
