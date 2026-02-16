<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSubscriptionPayment extends Model
{
    protected $fillable = [
        'tenant_id',
        'subscription_id',
        'plan_id',
        'order_id',
        'amount',
        'snap_token',
        'redirect_url',
        'status',
        'transaction_status',
        'payment_type',
        'transaction_id',
        'paid_at',
        'checked_at',
        'payment_payload',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'checked_at' => 'datetime',
        'payment_payload' => 'array',
    ];

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }
}
