<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceItem extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (ServiceItem $item): void {
            if ($item->price !== null && $item->quantity !== null) {
                $item->total = (float) $item->price * (int) $item->quantity;
            }
        });
    }

    protected $fillable = [
        'service_id',
        'product_id',
        'quantity',
        'price',
        'total',
        'hpp',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'decimal:2',
        'total' => 'decimal:2',
        'hpp' => 'decimal:2',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
