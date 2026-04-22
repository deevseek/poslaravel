<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'print_order_id',
        'product_id',
        'material_id',
        'size_id',
        'finishing_id',
        'qty',
        'price',
        'subtotal',
        'notes',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PrintOrder::class, 'print_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PrintProduct::class, 'product_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(PrintMaterial::class, 'material_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(PrintSize::class, 'size_id');
    }

    public function finishing(): BelongsTo
    {
        return $this->belongsTo(PrintFinishing::class, 'finishing_id');
    }
}
