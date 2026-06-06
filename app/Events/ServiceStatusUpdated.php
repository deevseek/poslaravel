<?php

namespace App\Events;

use App\Events\Concerns\BroadcastsWhenRealtimeIsAvailable;
use App\Models\Service;
use App\Tenancy\Support\TenantManager;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ServiceStatusUpdated implements ShouldBroadcast
{
    use BroadcastsWhenRealtimeIsAvailable, Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Service $service,
        public ?string $updatedBy = null
    ) {
    }

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('service.'.$this->service->id)];
        $tenantId = app(TenantManager::class)->current()?->id;

        if ($tenantId !== null) {
            $channels[] = new PrivateChannel("tenant.{$tenantId}.service.{$this->service->id}");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'ServiceStatusUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'service_id' => $this->service->id,
            'service_number' => $this->service->service_number,
            'status' => $this->service->status,
            'updated_by' => $this->updatedBy,
            'updated_at' => $this->service->updated_at?->toIso8601String(),
        ];
    }
}
