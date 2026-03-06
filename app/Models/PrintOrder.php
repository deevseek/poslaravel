<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintOrder extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_DESIGN = 'design';
    public const STATUS_PRODUCTION = 'production';
    public const STATUS_PRINTING = 'printing';
    public const STATUS_FINISHING = 'finishing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'order_number',
        'customer_id',
        'product_id',
        'width',
        'height',
        'unit',
        'qty',
        'material_id',
        'ink_profile_id',
        'status',
        'total_area',
        'total_material_usage',
        'estimated_ink_usage',
        'material_cost',
        'ink_cost',
        'inventory_cost',
        'finishing_cost',
        'operator_cost',
        'production_cost',
        'selling_price',
        'profit',
        'items_per_sheet',
    ];

    protected $casts = [
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'total_area' => 'decimal:4',
        'total_material_usage' => 'decimal:4',
        'estimated_ink_usage' => 'decimal:4',
        'material_cost' => 'decimal:2',
        'ink_cost' => 'decimal:2',
        'inventory_cost' => 'decimal:2',
        'finishing_cost' => 'decimal:2',
        'operator_cost' => 'decimal:2',
        'production_cost' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'profit' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PrintProduct::class, 'product_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(PrintMaterial::class, 'material_id');
    }

    public function inkProfile(): BelongsTo
    {
        return $this->belongsTo(InkProfile::class);
    }


    public function components(): HasMany
    {
        return $this->hasMany(PrintOrderComponent::class, 'print_order_id');
    }

}
