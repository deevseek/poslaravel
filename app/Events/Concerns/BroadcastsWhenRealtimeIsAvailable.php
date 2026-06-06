<?php

namespace App\Events\Concerns;

use App\Support\BroadcastServer;

trait BroadcastsWhenRealtimeIsAvailable
{
    public function broadcastWhen(): bool
    {
        return BroadcastServer::acceptsConnections();
    }
}
