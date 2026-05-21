<?php

namespace App\Services\PhotoBook;

use App\Events\PhotoBook\PhotobookDesignBuildProgressUpdated;
use App\Models\PhotobookContributorDesign;

class PhotobookBuildProgressService
{
    public function update(PhotobookContributorDesign $design, int $progress, string $step, ?array $meta = null): void
    {
        $progress = max(0, min(100, $progress));

        $design->forceFill([
            'schema_build_progress' => $progress,
            'schema_build_step' => $step,
        ])->save();

        event(new PhotobookDesignBuildProgressUpdated(
            designId: $design->id,
            progress: $progress,
            step: $step,
            schemaStatus: (string) $design->schema_status,
            previewStatus: $design->preview_status,
            meta: $meta ?? [],
        ));
    }
}
