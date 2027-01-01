<?php

namespace App\Support;

use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\Tenant;
use Carbon\Carbon;

class SubscriptionStatus
{
    public static function array(Tenant $tenant): array
    {
        $subscription = $tenant->latestSubscription()->first();
        $plan = $subscription?->plan ?? $tenant->plan;
        $end = $subscription?->end_date;
        $expired = $end === null || Carbon::now()->gt($end);
        $status = $subscription?->status
            ?? ($tenant->status === 'active' && ! $expired ? 'active' : 'inactive');

        return [
            'status' => $status,
            'is_expired' => $expired,
            'plan' => $plan ? [
                'id' => $plan->id,
                'name' => $plan->name,
                'billing_cycle' => $plan->billing_cycle,
                'price' => (float) $plan->price,
                'discounted_price' => (float) $plan->discounted_price,
            ] : null,
            'start_date' => $subscription?->start_date?->toDateString(),
            'end_date' => $end?->toDateString(),
            'days_remaining' => $end ? max(0, (int) $end->startOfDay()->diffInDays(Carbon::now()->startOfDay())) : null,
            'can_renew' => $plan !== null,
        ];
    }
}
