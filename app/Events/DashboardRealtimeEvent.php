<?php

namespace App\Events;

use App\Events\Concerns\BroadcastsWhenRealtimeIsAvailable;
use App\Tenancy\Support\TenantManager;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DashboardRealtimeEvent implements ShouldBroadcast
{
    use BroadcastsWhenRealtimeIsAvailable, Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $type,
        public array $payload = []
    ) {
    }

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('dashboard')];
        $tenantId = app(TenantManager::class)->current()?->id;

        if ($tenantId !== null) {
            $channels[] = new PrivateChannel("tenant.{$tenantId}.dashboard");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'DashboardRealtimeEvent';
    }

    public function broadcastWith(): array
    {
        return [
            'type' => $this->type,
            'payload' => $this->payload,
            'broadcasted_at' => now()->toIso8601String(),
        ];
    }
}
