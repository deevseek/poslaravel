<?php

namespace Tests\Feature;

use App\Events\PhotoBook\PhotobookDesignBuildProgressUpdated;
use App\Support\Realtime;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BroadcastFailureDoesNotHoldRequestTest extends TestCase
{
    public function test_broadcast_failure_does_not_fail_or_slow_request(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertNotFalse($socket, 'Failed to start dummy TCP server: '.$errstr);

        $port = (int) parse_url(stream_socket_get_name($socket, false), PHP_URL_PORT);

        $fakeBroadcaster = new class
        {
            public function broadcast(array $channels, string $event, array $payload = []): void
            {
                throw new \RuntimeException('Pusher simulator: connection reset');
            }
        };

        Broadcast::extend('fake-reverb', fn () => $fakeBroadcaster);

        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.skip_when_server_down' => true,
            'broadcasting.server_connect_timeout' => 0.2,
            'broadcasting.connections.reverb.driver' => 'fake-reverb',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => $port,
            'broadcasting.connections.reverb.options.scheme' => 'http',
        ]);

        Broadcast::purge('reverb');

        Route::get('/__test-broadcast-failure', function () {
            Realtime::send(new PhotobookDesignBuildProgressUpdated(1, 10, 'schema', 'ready', null));

            return response()->json(['ok' => true]);
        });

        Log::spy();

        $started = microtime(true);
        $this->get('/__test-broadcast-failure')->assertOk();
        $elapsed = microtime(true) - $started;

        $this->assertLessThan(2.0, $elapsed, 'Broadcast failure should not delay the request: '.$elapsed.'s');

        Log::shouldHaveReceived('warning')->withArgs(
            fn ($message, $context) => $message === 'Realtime broadcast failed'
                && ($context['event'] ?? null) === PhotobookDesignBuildProgressUpdated::class
        );
    }
}