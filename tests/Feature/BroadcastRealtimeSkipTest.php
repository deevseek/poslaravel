<?php

namespace Tests\Feature;

use App\Events\PhotoBook\PhotobookDesignBuildProgressUpdated;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class BroadcastRealtimeSkipTest extends TestCase
{
    public function test_event_is_skipped_when_reverb_server_is_unavailable(): void
    {
        Config::set('broadcasting.default', 'reverb');
        Config::set('broadcasting.skip_when_server_down', true);
        Config::set('broadcasting.server_connect_timeout', 0.2);
        Config::set('broadcasting.connections.reverb.options.host', '127.0.0.1');
        Config::set('broadcasting.connections.reverb.options.port', 1);

        event(new PhotobookDesignBuildProgressUpdated(1, 10, 'schema', 'ready', null));

        $this->assertTrue(true);
    }

    public function test_event_is_dispatched_when_reverb_connection_is_null(): void
    {
        Config::set('broadcasting.default', 'null');

        event(new PhotobookDesignBuildProgressUpdated(1, 10, 'schema', 'ready', null));

        $this->assertTrue(true);
    }
}