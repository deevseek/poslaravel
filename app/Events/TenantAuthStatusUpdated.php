<?php

namespace App\Events;

use App\Events\Concerns\BroadcastsWhenRealtimeIsAvailable;
use App\Tenancy\Models\Tenant;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TenantAuthStatusUpdated implements ShouldBroadcastNow
{
    use BroadcastsWhenRealtimeIsAvailable;
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public Tenant $tenant,
        public array $log,
        public bool $tenantOnline,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('tenant.'.$this->tenant->id.'.dashboard')];
    }

    public function broadcastAs(): string
    {
        return 'TenantAuthStatusUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'tenant' => [
                'id' => $this->tenant->id,
                'name' => $this->tenant->name,
                'subdomain' => $this->tenant->subdomain,
            ],
            'log' => $this->log,
            'tenant_online' => $this->tenantOnline,
            'broadcasted_at' => now()->toIso8601String(),
        ];
    }
}

