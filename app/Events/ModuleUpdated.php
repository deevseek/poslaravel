<?php

namespace App\Events;

use App\Events\Concerns\BroadcastsWhenRealtimeIsAvailable;
use App\Tenancy\Support\TenantManager;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ModuleUpdated implements ShouldBroadcast
{
    use BroadcastsWhenRealtimeIsAvailable, Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $module,
        public string $action,
        public int|string|null $recordId,
        public array $changes = [],
        public ?string $actor = null,
    ) {
    }

    public static function fromModel(Model $model, string $action, array $changes = []): self
    {
        return new self(
            module: str($model->getTable())->replace('_', '-')->toString(),
            action: $action,
            recordId: $model->getKey(),
            changes: $changes,
            actor: auth()->user()?->name,
        );
    }

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('modules')];
        $tenantId = app(TenantManager::class)->current()?->id;

        if ($tenantId !== null) {
            $channels[] = new PrivateChannel("tenant.{$tenantId}.modules");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'ModuleUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'module' => $this->module,
            'action' => $this->action,
            'record_id' => $this->recordId,
            'changes' => $this->changes,
            'actor' => $this->actor,
            'broadcasted_at' => now()->toIso8601String(),
        ];
    }
}
