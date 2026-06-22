<?php

namespace App\Tenancy\Models;

use App\Tenancy\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'subdomain',
        'database_name',
        'status',
        'plan_id',
        'feature_overrides',
        'referral_enabled',
        'referral_code',
        'commission_percentage',
        'referral_status',
        'referral_notes',
        'official_partner_name',
        'official_partner_logo_path',
    ];

    protected $casts = [
        'feature_overrides' => 'array',
        'referral_enabled' => 'boolean',
        'commission_percentage' => 'decimal:2',
    ];

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function latestSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany('start_date');
    }

    public function referralsMade(): HasMany
    {
        return $this->hasMany(TenantReferral::class, 'referrer_tenant_id');
    }

    public function referralReceived(): HasOne
    {
        return $this->hasOne(TenantReferral::class, 'referred_tenant_id');
    }

    public function referralCommissions(): HasMany
    {
        return $this->hasMany(TenantReferralCommission::class, 'referrer_tenant_id');
    }

    public function referralWithdrawals(): HasMany
    {
        return $this->hasMany(TenantReferralWithdrawal::class);
    }

    public function registration(): HasOne
    {
        return $this->hasOne(TenantRegistration::class, 'tenant_id');
    }
}
