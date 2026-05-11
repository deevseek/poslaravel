<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->appendFeatureToSubscriptionPlans();
        $this->appendFeatureToTenants();
        $this->appendFeatureToDefaultTenantSetting();
    }

    public function down(): void
    {
        $this->removeFeatureFromSubscriptionPlans();
        $this->removeFeatureFromTenants();
        $this->removeFeatureFromDefaultTenantSetting();
    }

    private function appendFeatureToSubscriptionPlans(): void
    {
        DB::table('subscription_plans')->orderBy('id')->chunkById(100, function ($plans): void {
            foreach ($plans as $plan) {
                $features = json_decode($plan->features ?? '[]', true);
                $features = is_array($features) ? $features : [];

                if (! in_array('debt_receivable_report', $features, true)) {
                    $features[] = 'debt_receivable_report';
                    DB::table('subscription_plans')->where('id', $plan->id)->update(['features' => json_encode(array_values($features))]);
                }
            }
        });
    }

    private function appendFeatureToTenants(): void
    {
        DB::table('tenants')->orderBy('id')->chunkById(100, function ($tenants): void {
            foreach ($tenants as $tenant) {
                if ($tenant->feature_overrides === null) {
                    continue;
                }

                $features = json_decode($tenant->feature_overrides, true);
                $features = is_array($features) ? $features : [];

                if (! in_array('debt_receivable_report', $features, true)) {
                    $features[] = 'debt_receivable_report';
                    DB::table('tenants')->where('id', $tenant->id)->update(['feature_overrides' => json_encode(array_values($features))]);
                }
            }
        });
    }

    private function appendFeatureToDefaultTenantSetting(): void
    {
        $setting = DB::table('settings')->where('key', 'tenant_default_features')->first();
        if (! $setting) {
            return;
        }

        $features = json_decode($setting->value ?? '[]', true);
        $features = is_array($features) ? $features : [];

        if (! in_array('debt_receivable_report', $features, true)) {
            $features[] = 'debt_receivable_report';
            DB::table('settings')->where('id', $setting->id)->update(['value' => json_encode(array_values($features))]);
        }
    }

    private function removeFeatureFromSubscriptionPlans(): void
    {
        DB::table('subscription_plans')->orderBy('id')->chunkById(100, function ($plans): void {
            foreach ($plans as $plan) {
                $features = json_decode($plan->features ?? '[]', true);
                $features = is_array($features) ? $features : [];
                $features = array_values(array_filter($features, fn ($feature) => $feature !== 'debt_receivable_report'));

                DB::table('subscription_plans')->where('id', $plan->id)->update(['features' => json_encode($features)]);
            }
        });
    }

    private function removeFeatureFromTenants(): void
    {
        DB::table('tenants')->orderBy('id')->chunkById(100, function ($tenants): void {
            foreach ($tenants as $tenant) {
                if ($tenant->feature_overrides === null) {
                    continue;
                }

                $features = json_decode($tenant->feature_overrides, true);
                $features = is_array($features) ? $features : [];
                $features = array_values(array_filter($features, fn ($feature) => $feature !== 'debt_receivable_report'));

                DB::table('tenants')->where('id', $tenant->id)->update(['feature_overrides' => json_encode($features)]);
            }
        });
    }

    private function removeFeatureFromDefaultTenantSetting(): void
    {
        $setting = DB::table('settings')->where('key', 'tenant_default_features')->first();
        if (! $setting) {
            return;
        }

        $features = json_decode($setting->value ?? '[]', true);
        $features = is_array($features) ? $features : [];
        $features = array_values(array_filter($features, fn ($feature) => $feature !== 'debt_receivable_report'));

        DB::table('settings')->where('id', $setting->id)->update(['value' => json_encode($features)]);
    }
};
