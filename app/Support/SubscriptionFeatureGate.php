<?php

namespace App\Support;

class SubscriptionFeatureGate
{
    public function __construct(private SubscriptionFeatureService $featureService)
    {
    }

    public function filterPermissionsForTenant(array $permissions): ?array
    {
        $planFeatures = $this->featureService->currentFeatures();

        if ($planFeatures === null) {
            return null;
        }

        $featurePermissions = collect(config('modules.subscription_feature_permissions', []));

        return collect($planFeatures)
            ->flatMap(fn (string $feature) => $featurePermissions->get($feature, []))
            ->unique()
            ->values()
            ->all();
    }
}
