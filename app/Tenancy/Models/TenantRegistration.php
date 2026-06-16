<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TenantRegistration extends Model
{
    protected $fillable = [
        'name',
        'subdomain',
        'admin_name',
        'email',
        'phone',
        'address',
        'plan_id',
        'tenant_id',
        'status',
        'payment_status',
        'payment_method',
        'payment_reference',
        'payment_amount',
        'payment_proof_path',
        'midtrans_order_id',
        'midtrans_transaction_status',
        'midtrans_payment_type',
        'midtrans_transaction_id',
        'midtrans_snap_token',
        'midtrans_redirect_url',
        'midtrans_paid_at',
        'payment_checked_at',
        'payment_payload',
        'password_encrypted',
        'voucher_id',
        'voucher_code',
        'voucher_free_months',
        'referrer_tenant_id',
        'referral_code',
        'approved_at',
        'rejected_at',
        'admin_note',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'midtrans_paid_at' => 'datetime',
        'payment_checked_at' => 'datetime',
        'payment_payload' => 'array',
        'payment_amount' => 'decimal:2',
    ];

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'referrer_tenant_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function paymentProofUrl(): ?string
    {
        if (! $this->payment_proof_path) {
            return null;
        }

        return Storage::disk('public')->url($this->payment_proof_path);
    }
}
