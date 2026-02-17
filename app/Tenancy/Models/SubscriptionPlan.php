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
    ];

    protected $casts = [
        'features' => 'array',
        'discount_percentage' => 'decimal:2',
    ];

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
