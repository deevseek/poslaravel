<?php

namespace App\Models;

use App\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;

class ShippingDepositOrder extends Model
{
    protected $guarded = [];
    protected $casts = ['amount'=>'decimal:2','paid_at'=>'datetime','expired_at'=>'datetime','raw_payload'=>'array'];
    public function getConnectionName() { return config('tenancy.central_connection', config('database.default')); }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function hasSnapTransaction(): bool { return filled($this->snap_token) || filled($this->snap_redirect_url); }
}
