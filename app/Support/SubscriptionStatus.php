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
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $endDate = $end?->copy()->startOfDay()->tz($timezone);
        $today = now($timezone)->startOfDay();
        $expired = $endDate === null || $today->gt($endDate);
        $daysRemaining = $endDate === null
            ? null
            : ($today->gt($endDate) ? 0 : (int) $endDate->diffInDays($today));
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
            'days_remaining' => $daysRemaining,
            'auto_renew' => (bool) ($subscription?->auto_renew ?? false),
            'can_renew' => $plan !== null,
        ];
    }
}
