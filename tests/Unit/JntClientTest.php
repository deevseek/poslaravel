<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Services\Jnt\JntClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class JntClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_signature_uses_base64_encoded_md5_hex_with_explicit_key(): void
    {
        $json = '{"weight":"1"}';

        $this->assertSame(base64_encode(md5($json.'secret')), app(JntClient::class)->signWithKey($json, 'secret'));
    }

    public function test_rate_uses_tariff_key_not_order_key(): void
    {
        $this->enableJnt([Setting::JNT_TARIFF_ENDPOINT => 'https://jnt.test/tariff', Setting::JNT_ORDER_KEY => 'order-key', Setting::JNT_TARIFF_KEY => 'tariff-key']);
        Http::fake(['https://jnt.test/tariff' => Http::response(['is_success' => 'true', 'content' => []])]);

        app(JntClient::class)->rate(['weight' => '1']);

        Http::assertSent(function ($request) {
            $data = $request->data()['data'];
            return $request->url() === 'https://jnt.test/tariff'
                && $request->data()['sign'] === base64_encode(md5($data.'tariff-key'))
                && $request->data()['sign'] !== base64_encode(md5($data.'order-key'));
        });
    }


    public function test_rate_posts_form_params_data_and_sign_without_bearer_authorization(): void
    {
        $this->enableJnt([
            Setting::JNT_TARIFF_ENDPOINT => 'https://jnt.test/tariff',
            Setting::JNT_TARIFF_KEY => 'tariff-key',
        ]);
        Http::fake(['https://jnt.test/tariff' => Http::response(['is_success' => 'true', 'content' => []])]);

        app(JntClient::class)->rate([
            'weight' => '1',
            'sendSiteCode' => 'JAKARTA',
            'destAreaCode' => 'KALIDERES',
            'cusName' => 'PROFESIONALSERVIS',
            'productType' => 'EZ',
        ]);

        Http::assertSent(function ($request) {
            $jsonData = $request->data()['data'] ?? '';

            return $request->method() === 'POST'
                && $request->url() === 'https://jnt.test/tariff'
                && str_contains($request->header('Content-Type')[0] ?? '', 'application/x-www-form-urlencoded')
                && $request->hasHeader('Accept', 'application/json')
                && ! $request->hasHeader('Authorization')
                && isset($request->data()['data'], $request->data()['sign'])
                && ($request->data()['sign'] ?? null) === base64_encode(md5($jsonData.'tariff-key'));
        });
    }

    public function test_create_order_uses_order_key(): void
    {
        $this->enableJnt([Setting::JNT_ORDER_ENDPOINT => 'https://jnt.test/order', Setting::JNT_ORDER_KEY => 'order-key']);
        Http::fake(['https://jnt.test/order' => Http::response(['detail' => [['status' => 'success']]])]);

        app(JntClient::class)->createOrder(['orderid' => 'ORDER-1']);

        Http::assertSent(function ($request) {
            $data = $request->data()['data_param'];
            return $request->data()['data_sign'] === base64_encode(md5($data.'order-key'))
                && isset(json_decode($data, true)['detail'][0]);
        });
    }

    public function test_cancel_uses_cancel_key(): void
    {
        $this->enableJnt([Setting::JNT_CANCEL_ENDPOINT => 'https://jnt.test/cancel', Setting::JNT_CANCEL_KEY => 'cancel-key']);
        Http::fake(['https://jnt.test/cancel' => Http::response(['detail' => [['status' => 'success']]])]);

        app(JntClient::class)->cancel('ORDER-1');

        Http::assertSent(function ($request) {
            $data = $request->data()['data_param'];
            return $request->data()['data_sign'] === base64_encode(md5($data.'cancel-key'))
                && isset(json_decode($data, true)['detail'][0]);
        });
    }

    public function test_tracking_uses_basic_auth_username_and_password(): void
    {
        $this->enableJnt([
            Setting::JNT_TRACK_ENDPOINT => 'https://jnt.test/track',
            Setting::JNT_TRACK_BASIC_USERNAME => 'track-user',
            Setting::JNT_TRACK_BASIC_PASSWORD => 'track-password',
        ]);
        Http::fake(['https://jnt.test/track' => Http::response(['ok' => true])]);

        app(JntClient::class)->track('AWB1');

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Basic '.base64_encode('track-user:track-password')));
    }

    public function test_tracking_uses_username_as_eccompanyid_and_basic_username_fallback(): void
    {
        $this->enableJnt([
            Setting::JNT_TRACK_ENDPOINT => 'https://jnt.test/track',
            Setting::JNT_USERNAME => 'PROFESIONALSERVIS',
            Setting::JNT_TRACK_BASIC_USERNAME => '',
            Setting::JNT_ECCOMPANY_ID => '',
            Setting::JNT_TRACK_BASIC_PASSWORD => 'G4BShKoikLeq',
        ]);
        Http::fake(['https://jnt.test/track' => Http::response(['ok' => true])]);

        app(JntClient::class)->track('AWB1');

        Http::assertSent(function ($request) {
            $payload = json_decode($request->body(), true);

            return $request->hasHeader('Authorization', 'Basic '.base64_encode('PROFESIONALSERVIS:G4BShKoikLeq'))
                && ($payload['eccompanyid'] ?? null) === 'PROFESIONALSERVIS';
        });
    }

    public function test_empty_credentials_return_clear_errors(): void
    {
        $this->enableJnt([
            Setting::JNT_ORDER_ENDPOINT => 'https://jnt.test/order',
            Setting::JNT_TARIFF_ENDPOINT => 'https://jnt.test/tariff',
            Setting::JNT_CANCEL_ENDPOINT => 'https://jnt.test/cancel',
        ]);

        $client = app(JntClient::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Tariff key J&T belum diisi.');
        $client->rate(['weight' => '1']);
    }

    public function test_enabled_jnt_requires_endpoint(): void
    {
        $this->enableJnt([Setting::JNT_ORDER_KEY => 'order-key']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Endpoint J&T belum diisi.');
        app(JntClient::class)->createOrder(['orderid' => 'ORDER-1']);
    }

    public function test_env_example_keeps_secrets_blank_but_documents_origin_fields(): void
    {
        $envExample = file_get_contents(base_path('.env.example'));

        $this->assertDoesNotMatchRegularExpression('/^[A-Z]{6,}SERVIS$/m', $envExample);
        $this->assertStringContainsString('JNT_ENABLED=false', $envExample);
        $this->assertStringContainsString('JNT_TARIFF_ENDPOINT=', $envExample);
        $this->assertStringContainsString('JNT_TARIFF_KEY=', $envExample);
        $this->assertStringContainsString('JNT_CUS_NAME=', $envExample);
        $this->assertStringContainsString('JNT_MODE=platform', $envExample);
        $this->assertStringContainsString('JNT_DEFAULT_PRODUCT_TYPE=EZ', $envExample);
    }

    public function test_blank_database_jnt_setting_falls_back_to_env_default(): void
    {
        Setting::setValue(Setting::JNT_USERNAME, '');

        $this->assertSame('PROFESIONALSERVIS', app(JntClient::class)->setting(Setting::JNT_USERNAME, 'PROFESIONALSERVIS'));
    }

    public function test_jnt_env_values_override_stale_database_settings(): void
    {
        Setting::setValue(Setting::JNT_TARIFF_KEY, 'stale-db-key');
        putenv('JNT_TARIFF_KEY=G4BShKoikLeq');

        try {
            $this->assertSame('G4BShKoikLeq', app(JntClient::class)->tariffKey());
        } finally {
            putenv('JNT_TARIFF_KEY');
        }
    }

    public function test_rate_invalid_authorization_error_includes_configuration_context(): void
    {
        $this->enableJnt([
            Setting::JNT_TARIFF_ENDPOINT => 'https://jnt.test/tariff',
            Setting::JNT_TARIFF_KEY => 'wrong-key',
        ]);
        Http::fake(['https://jnt.test/tariff' => Http::response(['is_success' => 'false', 'message' => 'invalid Authorization'])]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cek ongkir J&T gagal: credential ditolak oleh server J&T.');

        app(JntClient::class)->rate([
            'weight' => '1',
            'sendSiteCode' => 'JAKARTA',
            'destAreaCode' => 'KALIDERES',
            'cusName' => 'PROFESIONALSERVIS',
            'productType' => 'EZ',
        ]);
    }

    public function test_jnt_testing_env_template_is_available(): void
    {
        $env = file_get_contents(base_path('.env.jnt.testing.example'));

        $this->assertStringContainsString('JNT_TARIFF_KEY=', $env);
        $this->assertStringContainsString('JNT_CUS_NAME=', $env);
        $this->assertStringContainsString('authorized oleh tim J&T', $env);
        $this->assertStringContainsString('JNT_DEFAULT_PRODUCT_TYPE=EZ', $env);
        $this->assertStringContainsString('JNT_ORDER_ENDPOINT=', $env);
    }


    public function test_shipments_migration_does_not_add_tenant_id(): void
    {
        $migration = file_get_contents(base_path('database/migrations/2026_06_17_000002_create_shipments_table.php'));

        $this->assertStringNotContainsString('tenant_id', $migration);
    }

    public function test_queue_jobs_carry_tenant_slug_and_shipment_id(): void
    {
        $job = new \App\Jobs\CreateJntShipmentJob('ipung', 123);

        $this->assertSame('ipung', $job->tenantSlug);
        $this->assertSame(123, $job->shipmentId);
    }

    private function enableJnt(array $values = []): void
    {
        Setting::setValue(Setting::JNT_ENABLED, '1');
        foreach ($values as $key => $value) {
            Setting::setValue($key, $value);
        }
    }
}
