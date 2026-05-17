<?php
namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use Illuminate\Console\Command;

class DebugPhotobookPackageCommand extends Command
{
    protected $signature = 'photobook:debug-package {--design=}';
    protected $description = 'Debug package desain photobook';

    public function handle(): int
    {
        $design = PhotobookContributorDesign::find($this->option('design'));
        if (! $design) { $this->error('Design tidak ditemukan.'); return self::FAILURE; }
        $this->line('Design ID: '.$design->id);
        $this->line('Package status: '.($design->package_status ?? 'none'));
        $this->line('ZIP: '.($design->design_package_zip ?? '-'));
        $this->line('Extract path: '.($design->package_extract_path ?? '-'));
        $this->newLine();
        $this->line('Detected:');
        $this->line('IDML: '.($design->package_idml_file ?? '-'));
        $this->line('PDF: '.($design->package_pdf_file ?? '-'));
        $this->line('INDD: '.($design->package_indd_file ?? '-'));
        $this->line('Links: '.($design->package_links_path ? 'yes':'no'));
        $this->line('Document fonts: '.($design->package_fonts_path ? 'yes':'no'));
        $this->newLine();
        $this->line('Files:');
        foreach (($design->package_files ?? []) as $f) $this->line('- '.$f);
        return self::SUCCESS;
    }
}
