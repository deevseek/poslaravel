<?php

namespace App\Console\Commands;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\PhotobookDesignBuildPipelineService;
use Illuminate\Console\Command;

class DebugPhotobookCleanBackgroundCommand extends Command
{
    protected $signature = 'photobook:debug-clean-background {--design=} {--keep-temp}';

    protected $description = 'Debug clean editor background (IDML clean + LibreOffice fallback Scribus).';

    public function handle(PhotobookDesignBuildPipelineService $pipeline): int
    {
        $designId = (int) $this->option('design');
        $design = PhotobookContributorDesign::find($designId);
        if (! $design) {
            $this->error('Design tidak ditemukan.');
            return self::FAILURE;
        }

        $this->line('Debug clean background design: '.$design->id);
        $result = $pipeline->debugCleanEditorBackground($design, (bool) $this->option('keep-temp'));

        $this->line('clean_background_status='.(string) ($result['status'] ?? 'failed'));
        if (! empty($result['error'])) {
            $this->line('clean_background_error='.(string) $result['error']);
        }
        if (! empty($result['renderer'])) {
            $this->line('renderer='.(string) $result['renderer']);
        }
        foreach (($result['debug'] ?? []) as $key => $value) {
            $this->line($key.'='.(is_scalar($value) ? (string) $value : json_encode($value)));
        }

        return ($result['status'] ?? 'failed') === 'ready' ? self::SUCCESS : self::FAILURE;
    }
}
