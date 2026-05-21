<?php

namespace App\Jobs\PhotoBook;

use App\Models\PhotobookContributorDesign;
use App\Services\PhotoBook\PhotobookBuildProgressService;
use App\Services\PhotoBook\PhotobookDesignBuildPipelineService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BuildPhotobookDesignSchemaJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public int $designId, public bool $force = true)
    {
    }

    public function handle(PhotobookDesignBuildPipelineService $pipeline, PhotobookBuildProgressService $progressService): void
    {
        $design = PhotobookContributorDesign::find($this->designId);
        if (! $design) {
            return;
        }

        $design->update([
            'schema_status' => 'processing',
            'schema_error' => null,
            'schema_build_progress' => 0,
            'schema_build_step' => 'Menyiapkan proses build template',
            'schema_build_started_at' => now(),
            'schema_build_finished_at' => null,
        ]);
        $progressService->update($design->fresh(), 0, 'Menyiapkan proses build template');

        try {
            $pipeline->build($design->fresh(), $this->force, function (int $progress, string $step, ?array $meta = null) use ($progressService, $design): void {
                $progressService->update($design->fresh(), $progress, $step, $meta);
            });

            $design->refresh();
            $design->update([
                'schema_status' => 'ready',
                'schema_error' => null,
                'schema_build_progress' => 100,
                'schema_build_step' => 'Template siap digunakan',
                'schema_build_finished_at' => now(),
            ]);
            $progressService->update($design->fresh(), 100, 'Template siap digunakan');
        } catch (\Throwable $e) {
            $design->refresh();
            $lastProgress = (int) ($design->schema_build_progress ?? 0);
            $design->update([
                'schema_status' => 'failed',
                'schema_error' => $e->getMessage(),
                'schema_build_step' => 'Gagal diproses',
                'schema_build_finished_at' => now(),
            ]);
            $progressService->update($design->fresh(), $lastProgress, 'Gagal diproses', ['error' => $e->getMessage()]);

            \Log::error('PhotoBook design build failed', [
                'design_id' => $design->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
