<?php

namespace App\Tenancy\Services;

use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;

class TenantPlanModuleSynchronizer
{
    /**
     * @return array{plans_processed:int, tenants_checked:int, tenants_updated:int, modules_added:int}
     */
    public function sync(?SubscriptionPlan $selectedPlan = null): array
    {
        $summary = [
            'plans_processed' => 0,
            'tenants_checked' => 0,
            'tenants_updated' => 0,
            'modules_added' => 0,
        ];

        $plansQuery = SubscriptionPlan::query()->orderBy('id');

        if ($selectedPlan) {
            $plansQuery->whereKey($selectedPlan->getKey());
        }

        $plansQuery->chunkById(50, function ($plans) use (&$summary): void {
            foreach ($plans as $plan) {
                $planFeatures = $this->normalizeFeatures($plan->features ?? []);

                if ($planFeatures === []) {
                    $summary['plans_processed']++;
                    continue;
                }

                $planSummary = $this->syncPlan($plan, $planFeatures);

                $summary['plans_processed']++;
                $summary['tenants_checked'] += $planSummary['tenants_checked'];
                $summary['tenants_updated'] += $planSummary['tenants_updated'];
                $summary['modules_added'] += $planSummary['modules_added'];
            }
        });

        return $summary;
    }

    /**
     * @param  array<int, string>  $planFeatures
     * @return array{tenants_checked:int, tenants_updated:int, modules_added:int}
     */
    private function syncPlan(SubscriptionPlan $plan, array $planFeatures): array
    {
        $summary = [
            'tenants_checked' => 0,
            'tenants_updated' => 0,
            'modules_added' => 0,
        ];

        Tenant::query()
            ->where(function ($query) use ($plan): void {
                $query->where('plan_id', $plan->id)
                    ->orWhereHas('latestSubscription', fn ($subscriptionQuery) => $subscriptionQuery->where('plan_id', $plan->id));
            })
            ->orderBy('id')
            ->chunkById(100, function ($tenants) use (&$summary, $planFeatures): void {
                foreach ($tenants as $tenant) {
                    $summary['tenants_checked']++;
                    $tenantFeatures = $this->normalizeFeatures($tenant->feature_overrides ?? []);
                    $missingFeatures = array_values(array_diff($planFeatures, $tenantFeatures));

                    if ($missingFeatures === []) {
                        continue;
                    }

                    $syncedFeatures = array_values(array_unique(array_merge($tenantFeatures, $missingFeatures)));

                    DB::connection($tenant->getConnectionName())->table($tenant->getTable())
                        ->where('id', $tenant->id)
                        ->update(['feature_overrides' => json_encode($syncedFeatures)]);

                    $summary['tenants_updated']++;
                    $summary['modules_added'] += count($missingFeatures);
                }
            });

        return $summary;
    }

    /**
     * @param  mixed  $features
     * @return array<int, string>
     */
    private function normalizeFeatures(mixed $features): array
    {
        if (! is_array($features)) {
            return [];
        }

        return collect($features)
            ->filter(fn ($feature) => is_string($feature) && trim($feature) !== '')
            ->map(fn (string $feature) => trim($feature))
            ->unique()
            ->values()
            ->all();
    }
}
