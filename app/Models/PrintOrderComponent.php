<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintOrderComponent extends Model
{
    use HasFactory;

    protected $fillable = [
        'print_order_id',
        'print_product_component_id',
        'component_name',
        'component_type',
        'material_id',
        'quantity',
        'unit_cost',
        'total_cost',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PrintOrder::class, 'print_order_id');
    }

    public function productComponent(): BelongsTo
    {
        return $this->belongsTo(PrintProductComponent::class, 'print_product_component_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(PrintMaterial::class, 'material_id');
    }
}
