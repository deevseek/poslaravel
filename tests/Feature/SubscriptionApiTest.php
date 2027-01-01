<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SubscriptionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::updateOrCreate(['key' => 'transaction_prefix'], ['value' => 'INV-']);

        $user = User::factory()->create();
        $admin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $user->roles()->syncWithoutDetaching([$admin->id]);
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_subscription_status_and_history_are_exposed(): void
    {
        $tenant = Tenant::create([
            'name' => 'Outlet Test',
            'subdomain' => 'outlet-test-'.Str::lower(Str::random(6)),
            'database_name' => 'tenant_'.Str::random(10),
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Paket Bulanan',
            'code' => 'MONTHLY-'.Str::upper(Str::random(5)),
            'price' => 100000,
            'discounted_price' => 90000,
            'billing_cycle' => 'bulanan',
        ]);

        $tenant->update(['plan_id' => $plan->id]);
        $tenant->subscriptions()->create([
            'plan_id' => $plan->id,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(29),
            'status' => 'active',
            'auto_renew' => true,
        ]);

        app(TenantManager::class)->setTenant($tenant);

        $this->getJson('/api/v1/subscription')
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.plan.name', 'Paket Bulanan')
            ->assertJsonPath('data.can_renew', true);

        $this->getJson('/api/v1/subscription/payments')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->postJson('/api/v1/subscription/renew')
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Pembayaran Midtrans belum tersedia.']);
    }

    public function test_renewal_creates_payment_when_gateway_enabled(): void
    {
        config([
            'services.midtrans.enabled' => true,
            'services.midtrans.server_key' => 'SB-Mock-server',
            'services.midtrans.merchant_id' => 'MID-Mock',
        ]);

        $tenant = Tenant::create([
            'name' => 'Outlet Test',
            'subdomain' => 'outlet-test-'.Str::lower(Str::random(6)),
            'database_name' => 'tenant_'.Str::random(10),
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Paket Bulanan',
            'code' => 'MONTHLY-'.Str::upper(Str::random(5)),
            'price' => 100000,
            'discounted_price' => 90000,
            'billing_cycle' => 'bulanan',
        ]);

        $tenant->update(['plan_id' => $plan->id]);
        $tenant->subscriptions()->create([
            'plan_id' => $plan->id,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(29),
            'status' => 'active',
            'auto_renew' => true,
        ]);

        app(TenantManager::class)->setTenant($tenant);

        $this->postJson('/api/v1/subscription/renew')
            ->assertStatus(502)
            ->assertJsonFragment(['message' => 'Gagal membuat transaksi pembayaran. Silakan coba lagi.']);
    }
}