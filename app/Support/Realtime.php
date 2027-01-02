<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

class Realtime
{
    public const MAX_PAYLOAD_BYTES = 9_000;

    public static function send(object $event): void
    {
        try {
            broadcast($event);
        } catch (Throwable $e) {
            Log::warning('Realtime broadcast failed', [
                'event' => $event::class,
                'error' => $e->getMessage(),
            ]);
        }
    }
}