<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Tenancy\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantSettingController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::orderBy('price')->get();
        $featureOptions = config('modules.subscription_features', []);
        $featureValues = collect($featureOptions)->pluck('value')->all();
        $settings = Setting::whereIn('key', [
            Setting::TENANT_DEFAULT_PLAN_ID,
            Setting::TENANT_DEFAULT_STATUS,
            Setting::TENANT_DEFAULT_FEATURES,
        ])->pluck('value', 'key');

        $selectedFeatures = [];
        if (! empty($settings[Setting::TENANT_DEFAULT_FEATURES])) {
            $decoded = json_decode($settings[Setting::TENANT_DEFAULT_FEATURES], true);
            $selectedFeatures = is_array($decoded) ? $decoded : [];
        }

        if ($selectedFeatures === []) {
            $selectedFeatures = $featureValues;
        }

        $defaultPlanId = $settings[Setting::TENANT_DEFAULT_PLAN_ID] ?? '';
        $defaultStatus = $settings[Setting::TENANT_DEFAULT_STATUS] ?? 'active';

        return view('tenants.settings.index', compact(
            'plans',
            'featureOptions',
            'selectedFeatures',
            'defaultPlanId',
            'defaultStatus'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $featureOptions = config('modules.subscription_features', []);
        $featureValues = collect($featureOptions)->pluck('value')->all();

        $validated = $request->validate([
            'default_plan_id' => ['nullable', 'exists:subscription_plans,id'],
            'default_status' => ['required', 'in:active,suspended'],
            'default_features' => ['required', 'array', 'min:1'],
            'default_features.*' => ['string', 'in:'.implode(',', $featureValues)],
        ]);

        Setting::setValue(Setting::TENANT_DEFAULT_PLAN_ID, $validated['default_plan_id'] ?? '');
        Setting::setValue(Setting::TENANT_DEFAULT_STATUS, $validated['default_status']);
        Setting::setValue(Setting::TENANT_DEFAULT_FEATURES, json_encode($validated['default_features']));

        return back()->with('success', 'Pengaturan tenant berhasil diperbarui.');
    }
}
