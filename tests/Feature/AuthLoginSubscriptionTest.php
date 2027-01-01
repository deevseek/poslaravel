<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Middleware\InitializeTenant;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthLoginSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([InitializeTenant::class]);
    }

    private function tenantWithSubscription(bool $expired): array
    {
        $tenant = Tenant::create([
            'name' => $expired ? 'Outlet Kehabisan' : 'Outlet Aktif',
            'subdomain' => 'login-'.Str::lower(Str::random(10)),
            'database_name' => 'tenant_'.Str::random(10),
            'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => 'Paket Bulanan',
            'code' => 'LOGIN-MONTHLY',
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

        $user = \App\Models\User::factory()->create([
            'email' => Str::random(10).'@example.test',
            'password' => Hash::make('password123'),
        ]);

        $role = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $user->roles()->syncWithoutDetaching([$role->id]);

        app(TenantManager::class)->setTenant($tenant);

        return [$tenant, $user, $plan];
    }

    public function test_active_tenant_login_returns_token_and_subscription_block(): void
    {
        [$tenant, $user] = $this->tenantWithSubscription(false);

        $response = $this->withHeader('X-Tenant-Subdomain', $tenant->subdomain)
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'password123',
            ])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user', 'subscription'])
            ->assertJsonPath('subscription.status', 'active')
            ->assertJsonPath('subscription.is_expired', false)
            ->assertJsonPath('subscription.plan.name', 'Paket Bulanan');

        $this->assertNotEmpty($response->json('token'));
        $this->assertSame('Bearer', $response->json('token_type'));
    }

    public function test_expired_tenant_can_login_for_renewal_but_business_endpoint_is_blocked(): void
    {
        [$tenant, $user] = $this->tenantWithSubscription(true);

        $login = $this->withHeader('X-Tenant-Subdomain', $tenant->subdomain)
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'password123',
            ])
            ->assertOk()
            ->assertJsonPath('subscription.is_expired', true);

        $token = $login->json('token');
        $this->assertNotEmpty($token);

        $this->withHeader('X-Tenant-Subdomain', $tenant->subdomain)
            ->withToken('Bearer '.$token)
            ->getJson('/api/v1/subscription')
            ->assertOk()
            ->assertJsonPath('data.is_expired', true);

        $this->withHeader('X-Tenant-Subdomain', $tenant->subdomain)
            ->withToken('Bearer '.$token)
            ->getJson('/api/v1/cash-sessions')
            ->assertStatus(402)
            ->assertJsonPath('code', 'subscription_expired');
    }
}
