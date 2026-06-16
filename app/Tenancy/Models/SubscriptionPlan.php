<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'code',
        'price',
        'discount_percentage',
        'billing_cycle',
        'features',
        'show_on_landing',
        'show_on_referral',
    ];

    protected $casts = [
        'features' => 'array',
        'discount_percentage' => 'decimal:2',
        'show_on_landing' => 'boolean',
        'show_on_referral' => 'boolean',
    ];

    public const BILLING_CYCLES = [
        'monthly' => 'Bulanan',
        'yearly' => 'Tahunan',
        'weekly' => 'Mingguan',
    ];

    public static function billingCycleOptions(): array
    {
        return self::BILLING_CYCLES;
    }

    public static function billingCycleValidValues(): array
    {
        return array_merge(array_keys(self::billingCycleOptions()), array_map('strtolower', array_values(self::billingCycleOptions())));
    }

    public static function normalizeBillingCycle(string $value): string
    {
        $cycle = strtolower(trim($value));

        if (in_array($cycle, array_keys(self::billingCycleOptions()), true)) {
            return $cycle;
        }

        if (str_contains($cycle, 'tahun') || str_contains($cycle, 'year') || str_contains($cycle, 'annual')) {
            return 'yearly';
        }

        if (str_contains($cycle, 'bulan') || str_contains($cycle, 'month')) {
            return 'monthly';
        }

        if (str_contains($cycle, 'minggu') || str_contains($cycle, 'week')) {
            return 'weekly';
        }

        return $cycle;
    }

    public function getBillingCycleLabelAttribute(): string
    {
        $normalized = self::normalizeBillingCycle((string) $this->billing_cycle);

        return self::billingCycleOptions()[$normalized] ?? $this->billing_cycle;
    }

    public function getDiscountedPriceAttribute(): float
    {
        $discountPercentage = (float) ($this->discount_percentage ?? 0);
        $price = (float) $this->price;

        if ($discountPercentage <= 0) {
            return $price;
        }

        $discountAmount = ($price * min($discountPercentage, 100)) / 100;

        return max(0, $price - $discountAmount);
    }

    public function getHasDiscountAttribute(): bool
    {
        return (float) ($this->discount_percentage ?? 0) > 0;
    }

    public function getFeatureLabelsAttribute(): array
    {
        $featureOptions = collect(config('modules.subscription_features', []))
            ->mapWithKeys(fn (array $feature) => [$feature['value'] => $feature['label']]);

        return collect($this->features ?? [])
            ->map(fn (string $feature) => $featureOptions->get($feature, $feature))
            ->values()
            ->all();
    }

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }
}
