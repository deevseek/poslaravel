<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\PhotobookPdfPreviewService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GeneratePhotobookPagePreviewsCommand extends Command
{
    protected $signature = 'photobook:generate-page-previews {--design=} {--force}';
    protected $description = 'Generate preview gambar per halaman dari PDF package desain photobook';

    public function handle(PhotobookPdfPreviewService $service): int
    {
        $id = $this->option('design');
        if (! $id) { $this->error('Gunakan --design=ID'); return self::FAILURE; }

        $design = PhotobookContributorDesign::find($id);
        if (! $design) { $this->error('Design tidak ditemukan.'); return self::FAILURE; }

        try {
            $design->update(['preview_status' => 'processing', 'preview_error' => null]);
            if ($this->option('force')) {
                Storage::disk('public')->deleteDirectory("photobook/contributors/{$design->contributor_id}/designs/{$design->id}/pages");
            }
            $previews = $service->generatePagePreviews($design->refresh());
            $this->info("Preview halaman berhasil dibuat untuk design ID {$design->id}");
            $this->line('PDF: '.($design->package_pdf_file ?? '-'));
            $this->line('Pages: '.count($previews));
            $this->line('Output:');
            foreach ($previews as $path) $this->line('- '.basename($path));
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $design->update(['preview_status' => 'failed', 'preview_error' => $e->getMessage()]);
            $this->error('Gagal generate preview PDF: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
