<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'sales_user_id',
        'subtotal',
        'discount',
        'item_discount',
        'discount_percent',
        'tax_rate',
        'tax_amount',
        'shipping_cost',
        'shipping_provider',
        'shipping_status',
        'shipping_awb_no',
        'total',
        'payment_method',
        'paid_amount',
        'change_amount',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'item_discount' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesUser()
    {
        return $this->belongsTo(User::class, 'sales_user_id');
    }

    public function totalDiscount(): float
    {
        return (float) ($this->item_discount ?? 0) + (float) ($this->discount ?? 0);
    }

    public function shipment()
    {
        return $this->hasOne(Shipment::class);
    }

    public function service()
    {
        return $this->hasOne(Service::class);
    }
}
