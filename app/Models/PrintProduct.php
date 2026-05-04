<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrintProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'product_code',
        'product_size',
        'unit',
        'material_type',
        'ink_type',
        'production_system',
        'price_calculation_mode',
        'base_price',
        'hpp_value',
        'general_min_qty',
        'reseller_min_qty',
        'reseller_price',
        'reseller_besar_price',
        'reseller_kecil_price',
        'minimum_order',
        'description',
        'is_active',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'hpp_value' => 'decimal:2',
        'reseller_price' => 'decimal:2',
        'reseller_besar_price' => 'decimal:2',
        'reseller_kecil_price' => 'decimal:2',
        'general_min_qty' => 'integer',
        'reseller_min_qty' => 'integer',
        'minimum_order' => 'integer',
        'is_active' => 'boolean',
    ];
}
