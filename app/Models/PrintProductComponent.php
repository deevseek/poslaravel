<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintProductComponent extends Model
{
    use HasFactory;

    public const TYPE_PRINTING = 'printing';
    public const TYPE_MATERIAL = 'material';
    public const TYPE_FINISHING = 'finishing';
    public const TYPE_INVENTORY = 'inventory';

    protected $fillable = [
        'product_id',
        'component_name',
        'component_type',
        'material_id',
        'quantity',
        'cost',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'cost' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(PrintProduct::class, 'product_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(PrintMaterial::class, 'material_id');
    }

    public function orderComponents(): HasMany
    {
        return $this->hasMany(PrintOrderComponent::class);
    }
}
