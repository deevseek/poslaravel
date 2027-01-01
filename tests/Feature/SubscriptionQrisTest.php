<?php

namespace Tests\Feature;

use Carbon\Carbon;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantSubscriptionPayment;
use App\Tenancy\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SubscriptionQrisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.enabled' => true,
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.merchant_id' => 'MID-Mock',
            'services.midtrans.is_production' => false,
            'services.midtrans.validate_signature' => true,
        ]);
    }

    private function tenantWithPlan(bool $expired = false): array
    {
        $tenant = Tenant::create([
            'name' => 'Outlet QRIS',
            'subdomain' => 'qris-'.Str::lower(Str::random(8)),
            'database_name' => 'tenant_'.Str::random(10),
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Paket Bulanan',
            'code' => 'MONTHLY-QRIS',
            'price' => 100000,
            'discounted_price' => 90000,
            'billing_cycle' => 'bulanan',
        ]);

        $tenant->update(['plan_id' => $plan->id]);
        $tenant->subscriptions()->create([
            'plan_id' => $plan->id,
            'start_date' => $expired ? now()->subDays(40) : now()->subDay(),
            'end_date' => $expired ? now()->subDay() : now()->addDays(29),
            'status' => $expired ? 'expired' : 'active',
            'auto_renew' => false,
        ]);

        $user = User::factory()->create();
        $admin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $user->roles()->syncWithoutDetaching([$admin->id]);
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);

        app(TenantManager::class)->setTenant($tenant);

        return [$tenant, $plan, $user];
    }

    public function test_qris_returns_qr_string_and_webhook_changes_status_to_paid(): void
    {
        [$tenant, $plan] = $this->tenantWithPlan();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'qr_string' => 'data:image/png;base64,abc',
                'qr_status' => 'pending',
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'transaction_id' => 'TRX-QRIS-1',
                'expired_at' => now()->addHours(24)->toIso8601String(),
            ], 200),
        ]);

        $response = $this->withHeader('Idempotency-Key', 'qris-key-1')
            ->postJson('/api/v1/subscription/renew/qris')
            ->assertCreated()
            ->assertJsonPath('data.qr_string', 'data:image/png;base64,abc')
            ->assertJsonPath('data.order_id', fn ($value) => str_starts_with((string) $value, 'SUB-QRIS-'))
            ->assertJsonPath('data.payment_type', 'qris')
            ->assertJsonPath('data.status', 'pending');

        $order = $response->json('data.order_id');
        $this->assertDatabaseHas('tenant_subscription_payments', [
            'order_id' => $order,
            'qr_string' => 'data:image/png;base64,abc',
            'idempotency_key' => 'qris-key-1',
        ]);

        $payload = [
            'order_id' => $order,
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'gross_amount' => '90000.00',
            'payment_type' => 'qris',
            'transaction_id' => 'TRX-QRIS-1',
            'signature_key' => hash('sha512', $order.'200'.'90000.00'.'test-server-key'),
        ];

        $this->postJson('/api/midtrans/webhook', $payload)->assertOk();

        $this->getJson('/api/v1/subscription/qris/'.$order)
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.paid_at', fn ($value) => ! is_null($value));

        $subscription = $tenant->subscriptions()->latest('id')->first();
        $this->assertTrue($subscription->end_date->isFuture());
    }

    public function test_qris_without_qr_string_uses_action_image_url_and_remains_pending(): void
    {
        [$tenant] = $this->tenantWithPlan();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'id' => 'TRX-QRIS-ACTIONS',
                'status_code' => '201',
                'transaction_status' => 'pending',
                'payment_type' => 'qris',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'url' => 'https://cdn.example.com/qr-v1.png',
                    ],
                    [
                        'name' => 'generate-qr-code-v2',
                        'url' => 'https://cdn.example.com/qr-v2.png',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/subscription/renew/qris')
            ->assertCreated()
            ->assertJsonPath('data.qr_string', '')
            ->assertJsonPath('data.qr_image_url', 'https://cdn.example.com/qr-v2.png')
            ->assertJsonPath('data.status', 'pending');

        $order = $response->json('data.order_id');

        $this->assertDatabaseHas('tenant_subscription_payments', [
            'order_id' => $order,
            'qr_image_url' => 'https://cdn.example.com/qr-v2.png',
        ]);

        $this->getJson('/api/v1/subscription/qris/'.$order)
            ->assertOk()
            ->assertJsonPath('data.qr_string', '')
            ->assertJsonPath('data.qr_image_url', 'https://cdn.example.com/qr-v2.png');
    }

    public function test_days_remaining_is_zero_on_last_day_and_expired_only_after_end_date(): void
    {
        [$tenant] = $this->tenantWithPlan();

        $tenant->subscriptions()->latest()->update(['end_date' => now()->startOfDay()]);
        $this->getJson('/api/v1/subscription')
            ->assertOk()
            ->assertJsonPath('data.days_remaining', 0)
            ->assertJsonPath('data.is_expired', false);

        $tenant->subscriptions()->latest()->update(['end_date' => now()->subDay()->startOfDay()]);
        $this->getJson('/api/v1/subscription')
            ->assertOk()
            ->assertJsonPath('data.days_remaining', 0)
            ->assertJsonPath('data.is_expired', true);
    }

    public function test_duplicate_settlement_does_not_extend_twice(): void
    {
        [$tenant] = $this->tenantWithPlan();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'qr_string' => 'data:image/png;base64,abc',
                'transaction_status' => 'pending',
            ], 200),
        ]);

        $order = $this->postJson('/api/v1/subscription/renew/qris')
            ->assertCreated()
            ->json('data.order_id');

        $payload = [
            'order_id' => $order,
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'gross_amount' => '90000.00',
            'payment_type' => 'qris',
            'transaction_id' => 'TRX-DUP',
            'signature_key' => hash('sha512', $order.'200'.'90000.00'.'test-server-key'),
        ];

        $before = $tenant->subscriptions()->latest('id')->first()->end_date->toIso8601String();
        $this->postJson('/api/midtrans/webhook', $payload)->assertOk();
        $afterFirst = $tenant->subscriptions()->latest('id')->first()->end_date->toIso8601String();

        $this->postJson('/api/midtrans/webhook', $payload)->assertOk();
        $afterSecond = $tenant->subscriptions()->latest('id')->first()->end_date->toIso8601String();

        $this->assertSame($afterFirst, $afterSecond);
        $this->assertTrue(Carbon::parse($afterSecond)->gt(Carbon::parse($before)));
    }

    public function test_renewal_reuses_unexpired_pending_qris_payment(): void
    {
        [$tenant, $plan] = $this->tenantWithPlan();

        $pending = TenantSubscriptionPayment::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'order_id' => 'SUB-QRIS-REUSE-1',
            'amount' => 90000,
            'status' => 'pending',
            'payment_type' => 'qris',
            'qr_string' => 'data:image/png;base64,reuse',
            'qr_expires_at' => now()->addHours(2),
        ]);

        $this->postJson('/api/v1/subscription/renew/qris')
            ->assertOk()
            ->assertJsonPath('data.order_id', 'SUB-QRIS-REUSE-1')
            ->assertJsonPath('data.qr_string', 'data:image/png;base64,reuse');

        $this->assertSame(1, TenantSubscriptionPayment::where('tenant_id', $tenant->id)->count());
    }

    public function test_qris_create_failure_reports_gateway_message(): void
    {
        [$tenant] = $this->tenantWithPlan();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'error_code' => '5001',
                'error_message' => 'QRIS Core API belum aktif',
            ], 400),
        ]);

        $this->postJson('/api/v1/subscription/renew/qris')
            ->assertStatus(502)
            ->assertJsonPath('gateway.code', 'QRIS_CREATE_FAILED')
            ->assertJsonPath('gateway.message', fn ($value) => str_contains((string) $value, 'QRIS Core API belum aktif'));

        $this->assertDatabaseMissing('tenant_subscription_payments', [
            'qr_string' => 'data:image/png;base64,',
        ]);
    }

    public function test_qris_core_402_marks_payment_failed_and_returns_gateway_message(): void
    {
        [$tenant] = $this->tenantWithPlan();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '402',
                'status_message' => 'Payment channel is not activated.',
                'id' => '1234567890',
            ], 402),
        ]);

        $this->postJson('/api/v1/subscription/renew/qris')
            ->assertStatus(502)
            ->assertJsonPath('gateway.code', 'QRIS_CREATE_FAILED')
            ->assertJsonPath('gateway.message', fn ($value) => str_contains((string) $value, 'Payment channel is not activated.'));

        $payment = TenantSubscriptionPayment::where('tenant_id', $tenant->id)->latest('id')->firstOrFail();
        $this->assertSame('failed', $payment->status);
        $this->assertSame('', (string) $payment->qr_string);
        $this->assertNull($payment->qr_image_url);
    }

    public function test_snap_renewal_uses_snap_flow_and_returns_token(): void
    {
        [$tenant, $plan] = $this->tenantWithPlan();

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'status_code' => '201',
                'token' => 'snap-token-1',
                'redirect_url' => 'https://snap.midtrans.com/12345',
                'transaction_status' => 'pending',
            ], 201),
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'token' => 'snap-token-1',
                'redirect_url' => 'https://snap.midtrans.com/12345',
                'transaction_status' => 'pending',
            ], 201),
        ]);

        $response = $this->postJson('/api/v1/subscription/renew/snap', ['plan_id' => $plan->id])
            ->assertCreated()
            ->assertJsonPath('data.snap_token', 'snap-token-1')
            ->assertJsonPath('data.redirect_url', 'https://snap.midtrans.com/12345')
            ->assertJsonPath('data.payment_type', 'snap');

        $payment = TenantSubscriptionPayment::where('order_id', $response->json('data.order_id'))->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('snap', $payment->payment_type);
    }

    public function test_expired_renewal_starts_from_now_and_extends_one_cycle(): void
    {
        [$tenant, $plan] = $this->tenantWithPlan(expired: true);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'qr_string' => 'data:image/png;base64,abc',
                'transaction_status' => 'pending',
            ], 200),
        ]);

        $order = $this->postJson('/api/v1/subscription/renew/qris')
            ->assertCreated()
            ->json('data.order_id');

        $payload = [
            'order_id' => $order,
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'gross_amount' => '90000.00',
            'payment_type' => 'qris',
            'transaction_id' => 'TRX-EXPIRED',
            'signature_key' => hash('sha512', $order.'200'.'90000.00'.'test-server-key'),
        ];

        $this->postJson('/api/midtrans/webhook', $payload)->assertOk();

        $subscription = $tenant->subscriptions()->latest('id')->first();
        $this->assertTrue($subscription->end_date->isFuture());
        $this->assertTrue($subscription->end_date->gt(now()->addDays(20)));
        $this->assertSame('active', $subscription->status);
        $this->assertSame($plan->id, (int) $subscription->plan_id);
    }

    public function test_renewal_uses_selected_plan_from_backend(): void
    {
        [$tenant] = $this->tenantWithPlan();

        $yearly = SubscriptionPlan::create([
            'name' => 'Paket Tahunan',
            'code' => 'YEARLY-QRIS',
            'price' => 750000,
            'billing_cycle' => 'tahunan',
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'qr_string' => 'data:image/png;base64,plan',
                'transaction_status' => 'pending',
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/subscription/renew/qris', ['plan_id' => $yearly->id])
            ->assertCreated()
            ->assertJsonPath('data.amount', 750000)
            ->assertJsonPath('data.plan_id', $yearly->id);

        $payment = TenantSubscriptionPayment::where('order_id', $response->json('data.order_id'))->firstOrFail();
        $this->assertSame($yearly->id, (int) $payment->plan_id);
        $this->assertNotEmpty($response->json('data.qr_string'));
    }

    public function test_expired_tenant_is_blocked_from_business_api_but_subscription_still_accessible(): void
    {
        [$tenant] = $this->tenantWithPlan(expired: true);

        $this->getJson('/api/v1/cash-sessions')
            ->assertStatus(402)
            ->assertJsonPath('code', 'subscription_expired');

        $this->getJson('/api/v1/subscription')
            ->assertOk()
            ->assertJsonPath('data.is_expired', true);
    }
}
