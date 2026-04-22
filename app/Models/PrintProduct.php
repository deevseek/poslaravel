<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrintProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'material_type',
        'ink_type',
        'base_price',
        'minimum_order',
        'is_active',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'minimum_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(PrintOrder::class, 'product_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(PrintProductComponent::class, 'product_id');
    }
}
