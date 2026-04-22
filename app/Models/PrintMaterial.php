<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrintMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'grammage', 'material_type', 'width_cm', 'length_cm', 'stock_qty', 'unit', 'cost_per_unit', 'extra_price', 'description', 'supplier_id', 'inventory_product_id',
    ];

    protected $casts = [
        'stock_qty' => 'decimal:2',
        'cost_per_unit' => 'decimal:2',
        'extra_price' => 'decimal:2',
    ];
}
