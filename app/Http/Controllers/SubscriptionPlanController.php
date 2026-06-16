<?php

namespace App\Http\Controllers;

use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\SubscriptionPlan;
use App\Tenancy\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionPlanController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::orderBy('price')->paginate(10);

        return view('subscription-plans.index', compact('plans'));
    }

    public function create(): View
    {
        $featureOptions = config('modules.subscription_features', []);
        $billingCycles = SubscriptionPlan::billingCycleOptions();

        return view('subscription-plans.create', compact('featureOptions', 'billingCycles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $featureOptions = config('modules.subscription_features', []);
        $featureValues = collect($featureOptions)->pluck('value')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:subscription_plans,code'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'billing_cycle' => ['required', Rule::in(SubscriptionPlan::billingCycleValidValues())],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', Rule::in($featureValues)],
            'show_on_landing' => ['nullable', 'boolean'],
            'show_on_referral' => ['nullable', 'boolean'],
        ]);

        $features = $this->normalizeFeatures($validated['features'] ?? [], $featureOptions);

        SubscriptionPlan::create([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'price' => $validated['price'],
            'discount_percentage' => $validated['discount_percentage'] ?? 0,
            'billing_cycle' => SubscriptionPlan::normalizeBillingCycle((string) $validated['billing_cycle']),
            'features' => $features ?: null,
            'show_on_landing' => $request->boolean('show_on_landing'),
            'show_on_referral' => $request->boolean('show_on_referral'),
        ]);

        return redirect()->route('subscription-plans.index')
            ->with('success', 'Paket langganan berhasil ditambahkan.');
    }

    public function edit(SubscriptionPlan $subscriptionPlan): View
    {
        $featureOptions = config('modules.subscription_features', []);
        $selectedFeatures = $this->resolveSelectedFeatures($subscriptionPlan->features ?? [], $featureOptions);
        $billingCycles = SubscriptionPlan::billingCycleOptions();
        $selectedBillingCycle = old('billing_cycle', SubscriptionPlan::normalizeBillingCycle((string) $subscriptionPlan->billing_cycle));

        return view('subscription-plans.edit', compact('subscriptionPlan', 'featureOptions', 'selectedFeatures', 'billingCycles', 'selectedBillingCycle'));
    }

    public function update(Request $request, SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        $featureOptions = config('modules.subscription_features', []);
        $featureValues = collect($featureOptions)->pluck('value')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('subscription_plans', 'code')->ignore($subscriptionPlan->id)],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'billing_cycle' => ['required', Rule::in(SubscriptionPlan::billingCycleValidValues())],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', Rule::in($featureValues)],
            'show_on_landing' => ['nullable', 'boolean'],
            'show_on_referral' => ['nullable', 'boolean'],
        ]);

        $features = $this->normalizeFeatures($validated['features'] ?? [], $featureOptions);

        $subscriptionPlan->update([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'price' => $validated['price'],
            'discount_percentage' => $validated['discount_percentage'] ?? 0,
            'billing_cycle' => SubscriptionPlan::normalizeBillingCycle((string) $validated['billing_cycle']),
            'features' => $features ?: null,
            'show_on_landing' => $request->boolean('show_on_landing'),
            'show_on_referral' => $request->boolean('show_on_referral'),
        ]);

        return redirect()->route('subscription-plans.index')
            ->with('success', 'Paket langganan berhasil diperbarui.');
    }

    public function destroy(SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        if (Tenant::where('plan_id', $subscriptionPlan->id)->exists() ||
            Subscription::where('plan_id', $subscriptionPlan->id)->exists()) {
            return redirect()->route('subscription-plans.index')
                ->with('error', 'Paket masih digunakan oleh tenant atau langganan aktif.');
        }

        $subscriptionPlan->delete();

        return redirect()->route('subscription-plans.index')
            ->with('success', 'Paket langganan berhasil dihapus.');
    }

    public function toggleLandingVisibility(SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        $subscriptionPlan->update([
            'show_on_landing' => ! $subscriptionPlan->show_on_landing,
        ]);

        return redirect()->route('subscription-plans.index')
            ->with('success', 'Visibilitas paket di landing page berhasil diperbarui.');
    }

    public function toggleReferralVisibility(SubscriptionPlan $subscriptionPlan): RedirectResponse
    {
        $subscriptionPlan->update([
            'show_on_referral' => ! $subscriptionPlan->show_on_referral,
        ]);

        return redirect()->route('subscription-plans.index')
            ->with('success', 'Visibilitas paket di link referral berhasil diperbarui.');
    }

    private function normalizeFeatures(array $features, array $availableFeatures): array
    {
        $featureValues = collect($availableFeatures)->pluck('value');

        return collect($features)
            ->filter(fn (string $feature) => $featureValues->contains($feature))
            ->unique()
            ->values()
            ->all();
    }

    private function resolveSelectedFeatures(array $storedFeatures, array $availableFeatures): array
    {
        $availableValues = collect($availableFeatures)->pluck('value');
        $labelToValueMap = collect($availableFeatures)
            ->mapWithKeys(fn (array $feature) => [$feature['label'] => $feature['value']]);

        return collect($storedFeatures)
            ->map(function (string $feature) use ($availableValues, $labelToValueMap) {
                if ($availableValues->contains($feature)) {
                    return $feature;
                }

                return $labelToValueMap->get($feature);
            })
            ->filter()
            ->values()
            ->all();
    }
}
