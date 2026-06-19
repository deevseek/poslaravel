<?php

namespace App\Models;

use App\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;

class ShippingWallet extends Model
{
    protected $guarded = [];
    protected $casts = ['balance' => 'decimal:2', 'reserved_balance' => 'decimal:2'];
    public function getConnectionName() { return config('tenancy.central_connection', config('database.default')); }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function transactions() { return $this->hasMany(ShippingWalletTransaction::class); }
    public function getAvailableBalanceAttribute(): float { return round((float) $this->balance - (float) $this->reserved_balance, 2); }
}
