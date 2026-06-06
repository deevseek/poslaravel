<?php

namespace App\Events;

use App\Events\Concerns\BroadcastsWhenRealtimeIsAvailable;
use App\Tenancy\Models\LandingPageVisit;
use App\Tenancy\Services\LandingGrowthService;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LandingGrowthUpdated implements ShouldBroadcastNow
{
    use BroadcastsWhenRealtimeIsAvailable, Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $type,
        public LandingPageVisit $visit,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('landing-growth')];
    }

    public function broadcastAs(): string
    {
        return 'LandingGrowthUpdated';
    }

    public function broadcastWith(): array
    {
        return app(LandingGrowthService::class)->realtimePayload($this->type, $this->visit);
    }
}
