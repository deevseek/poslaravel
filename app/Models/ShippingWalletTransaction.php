<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingWalletTransaction extends Model
{
    protected $guarded = [];
    protected $casts = ['amount'=>'decimal:2','balance_before'=>'decimal:2','balance_after'=>'decimal:2','reserved_before'=>'decimal:2','reserved_after'=>'decimal:2','metadata'=>'array'];
    public function getConnectionName() { return config('tenancy.central_connection', config('database.default')); }
    public function wallet() { return $this->belongsTo(ShippingWallet::class, 'shipping_wallet_id'); }
}
