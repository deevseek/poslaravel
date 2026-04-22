<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'material_type',
        'width_cm',
        'length_cm',
        'stock_qty',
        'unit',
        'cost_per_unit',
        'supplier_id',
        'inventory_product_id',
    ];

    protected $casts = [
        'width_cm' => 'decimal:2',
        'length_cm' => 'decimal:2',
        'stock_qty' => 'decimal:2',
        'cost_per_unit' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function inventoryProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'inventory_product_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(PrintOrder::class, 'material_id');
    }
}
