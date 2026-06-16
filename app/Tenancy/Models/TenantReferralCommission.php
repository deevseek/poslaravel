<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TenantReferralCommission extends Model
{
    protected $fillable = ['tenant_referral_id','referrer_tenant_id','referred_tenant_id','tenant_subscription_payment_id','tenant_registration_id','period_month','period_year','base_amount','commission_percentage','commission_amount','status','available_at','paid_at','notes'];
    protected $casts = ['base_amount'=>'decimal:2','commission_percentage'=>'decimal:2','commission_amount'=>'decimal:2','available_at'=>'datetime','paid_at'=>'datetime'];
    public function getConnectionName(){ return config('tenancy.central_connection','mysql'); }
    public function referral(): BelongsTo { return $this->belongsTo(TenantReferral::class, 'tenant_referral_id'); }
    public function referrer(): BelongsTo { return $this->belongsTo(Tenant::class, 'referrer_tenant_id'); }
    public function referred(): BelongsTo { return $this->belongsTo(Tenant::class, 'referred_tenant_id'); }
    public function payment(): BelongsTo { return $this->belongsTo(TenantSubscriptionPayment::class, 'tenant_subscription_payment_id'); }
    public function registration(): BelongsTo { return $this->belongsTo(TenantRegistration::class, 'tenant_registration_id'); }
    public function withdrawals(): BelongsToMany { return $this->belongsToMany(TenantReferralWithdrawal::class, 'tenant_referral_commission_withdrawal'); }
}
