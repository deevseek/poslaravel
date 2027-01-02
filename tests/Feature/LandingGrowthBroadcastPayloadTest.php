<?php

namespace Tests\Feature;

use App\Events\LandingGrowthUpdated;
use App\Tenancy\Models\LandingPageVisit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LandingGrowthBroadcastPayloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_growth_event_payload_stays_below_reverb_limit(): void
    {
        $sources = ['direct', 'google', 'instagram', 'facebook', 'email', 'sms', 'referral', 'partner'];
        $rows = [];

        foreach (range(0, 89) as $daysAgo) {
            $at = now()->subDays($daysAgo)->setTime(12, 0, 0);

            foreach ($sources as $source) {
                $rows[] = [
                    'visitor_uuid' => (string) Str::uuid(),
                    'path' => '/',
                    'utm_source' => $source,
                    'device_type' => 'desktop',
                    'browser' => 'Chrome',
                    'user_agent' => 'payload-test-agent',
                    'created_at' => $at,
                    'updated_at' => $at,
                ];
            }
        }

        LandingPageVisit::insert($rows);

        $visit = LandingPageVisit::latest()->firstOrFail();
        $event = new LandingGrowthUpdated('visit.created', $visit);
        $payload = $event->broadcastWith();
        $json = json_encode($payload);

        $this->assertLessThan(
            4_000,
            strlen($json),
            'LandingGrowthUpdated payload should be a compact summary, not full series: '.strlen($json).' bytes'
        );

        $this->assertArrayHasKey('visit', $payload);
        $this->assertSame($visit->id, $payload['visit']['id']);
        $this->assertArrayHasKey('metrics_by_days', $payload);
        $this->assertArrayHasKey(30, $payload['metrics_by_days']);

        $bucket = $payload['metrics_by_days'][30];

        $this->assertArrayNotHasKey('daily', $bucket);
        $this->assertArrayNotHasKey('sources', $bucket);
        $this->assertArrayNotHasKey('devices', $bucket);

        $this->assertArrayHasKey('total_visits', $bucket);
        $this->assertArrayHasKey('unique_visitors', $bucket);
        $this->assertArrayHasKey('conversions', $bucket);
        $this->assertArrayHasKey('conversion_rate', $bucket);

        $full = app(\App\Tenancy\Services\LandingGrowthService::class)->metricsPayload(30);
        $this->assertArrayHasKey('daily', $full);
        $this->assertGreaterThan(0, count($full['daily']));
        $this->assertArrayHasKey('sources', $full);
        $this->assertArrayHasKey('devices', $full);
    }
}