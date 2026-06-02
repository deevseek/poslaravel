<?php

namespace Tests\Feature;

use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Services\TenantPlanModuleSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantPlanModuleSynchronizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_missing_plan_modules_to_tenants_without_removing_existing_modules(): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Premium',
            'code' => 'premium',
            'price' => 100000,
            'billing_cycle' => 'monthly',
            'features' => ['dashboard', 'pos', 'kasbon'],
        ]);

        $tenant = Tenant::create([
            'name' => 'Tenant Premium',
            'subdomain' => 'tenant-premium',
            'database_name' => 'tenant_premium',
            'status' => 'active',
            'plan_id' => $plan->id,
            'feature_overrides' => ['dashboard', 'custom_module'],
        ]);

        $summary = app(TenantPlanModuleSynchronizer::class)->sync($plan);

        $tenant->refresh();

        $this->assertSame(1, $summary['plans_processed']);
        $this->assertSame(1, $summary['tenants_checked']);
        $this->assertSame(1, $summary['tenants_updated']);
        $this->assertSame(2, $summary['modules_added']);
        $this->assertSame(['dashboard', 'custom_module', 'pos', 'kasbon'], $tenant->feature_overrides);
    }

    public function test_it_only_syncs_tenants_for_the_selected_plan(): void
    {
        $basicPlan = SubscriptionPlan::create([
            'name' => 'Basic',
            'code' => 'basic',
            'price' => 50000,
            'billing_cycle' => 'monthly',
            'features' => ['dashboard', 'pos'],
        ]);

        $premiumPlan = SubscriptionPlan::create([
            'name' => 'Premium',
            'code' => 'premium',
            'price' => 100000,
            'billing_cycle' => 'monthly',
            'features' => ['dashboard', 'kasbon'],
        ]);

        $basicTenant = Tenant::create([
            'name' => 'Tenant Basic',
            'subdomain' => 'tenant-basic',
            'database_name' => 'tenant_basic',
            'status' => 'active',
            'plan_id' => $basicPlan->id,
            'feature_overrides' => ['dashboard'],
        ]);

        $premiumTenant = Tenant::create([
            'name' => 'Tenant Premium',
            'subdomain' => 'tenant-premium',
            'database_name' => 'tenant_premium',
            'status' => 'active',
            'plan_id' => $premiumPlan->id,
            'feature_overrides' => ['dashboard'],
        ]);

        $summary = app(TenantPlanModuleSynchronizer::class)->sync($premiumPlan);

        $basicTenant->refresh();
        $premiumTenant->refresh();

        $this->assertSame(1, $summary['plans_processed']);
        $this->assertSame(1, $summary['tenants_checked']);
        $this->assertSame(['dashboard'], $basicTenant->feature_overrides);
        $this->assertSame(['dashboard', 'kasbon'], $premiumTenant->feature_overrides);
    }
}
