<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSubscriptionPayment extends Model
{
    public const RENEWAL_LINK_LIFETIME_HOURS = 24;

    public const CLOSED_TRANSACTION_STATUSES = ['expire', 'expired', 'cancel', 'deny', 'failure'];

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
        'qr_string',
        'qr_image_url',
        'qr_expires_at',
        'idempotency_key',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'checked_at' => 'datetime',
        'payment_payload' => 'array',
        'qr_expires_at' => 'datetime',
    ];

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }

    public function hasReusableRedirectUrl(): bool
    {
        return $this->status === 'pending'
            && filled($this->redirect_url)
            && ! $this->hasClosedTransactionStatus()
            && ! $this->isRedirectExpired();
    }

    public function hasClosedTransactionStatus(): bool
    {
        return in_array(strtolower((string) $this->transaction_status), self::CLOSED_TRANSACTION_STATUSES, true);
    }

    public function isRedirectExpired(): bool
    {
        return $this->created_at !== null
            && $this->created_at->lte(now()->subHours(self::RENEWAL_LINK_LIFETIME_HOURS));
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
