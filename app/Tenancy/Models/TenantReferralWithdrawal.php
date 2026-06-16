<?php

namespace App\Tenancy\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TenantReferralWithdrawal extends Model
{
    protected $fillable = ['tenant_id','amount','status','bank_name','bank_account_name','bank_account_number','requested_at','approved_at','paid_at','rejected_at','rejection_note','admin_id'];
    protected $casts = ['amount'=>'decimal:2','requested_at'=>'datetime','approved_at'=>'datetime','paid_at'=>'datetime','rejected_at'=>'datetime'];
    public function getConnectionName(){ return config('tenancy.central_connection','mysql'); }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function admin(): BelongsTo { return $this->belongsTo(User::class, 'admin_id'); }
    public function commissions(): BelongsToMany { return $this->belongsToMany(TenantReferralCommission::class, 'tenant_referral_commission_withdrawal'); }
}
