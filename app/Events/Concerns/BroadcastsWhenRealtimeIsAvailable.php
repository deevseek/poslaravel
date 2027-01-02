<?php

namespace App\Events\Concerns;

use App\Support\BroadcastServer;
use App\Support\Realtime;
use Illuminate\Support\Facades\Log;

trait BroadcastsWhenRealtimeIsAvailable
{
    public function broadcastWhen(): bool
    {
        if (! BroadcastServer::acceptsConnections()) {
            return false;
        }

        if (method_exists($this, 'broadcastWith')) {
            $json = json_encode($this->broadcastWith());

            if ($json === false || strlen($json) > Realtime::MAX_PAYLOAD_BYTES) {
                Log::warning('Realtime broadcast skipped: payload too large', [
                    'event' => $this::class,
                    'bytes' => $json === false ? null : strlen($json),
                    'limit' => Realtime::MAX_PAYLOAD_BYTES,
                ]);

                return false;
            }
        }

        return true;
    }
}
