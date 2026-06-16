<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantReferral extends Model
{
    protected $fillable = ['referrer_tenant_id','referred_tenant_id','referral_code','status','started_at','stopped_at'];
    protected $casts = ['started_at'=>'datetime','stopped_at'=>'datetime'];
    public function getConnectionName(){ return config('tenancy.central_connection','mysql'); }
    public function referrer(): BelongsTo { return $this->belongsTo(Tenant::class, 'referrer_tenant_id'); }
    public function referred(): BelongsTo { return $this->belongsTo(Tenant::class, 'referred_tenant_id'); }
    public function commissions(): HasMany { return $this->hasMany(TenantReferralCommission::class); }
}
