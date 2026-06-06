<?php

namespace App\Events\PhotoBook;

use App\Events\Concerns\BroadcastsWhenRealtimeIsAvailable;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PhotobookDesignBuildProgressUpdated implements ShouldBroadcastNow
{
    use BroadcastsWhenRealtimeIsAvailable;
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public int $designId,
        public int $progress,
        public string $step,
        public string $schemaStatus,
        public ?string $previewStatus,
        public array $meta = [],
    ) {
    }

    public function broadcastOn(): array
    {
        return [new Channel('photobook.design.'.$this->designId)];
    }

    public function broadcastAs(): string
    {
        return 'photobook.design.build.progress';
    }

    public function broadcastWith(): array
    {
        return [
            'design_id' => $this->designId,
            'progress' => $this->progress,
            'step' => $this->step,
            'schema_status' => $this->schemaStatus,
            'preview_status' => $this->previewStatus,
            'meta' => $this->meta,
        ];
    }
}
