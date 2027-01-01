<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'product_id',
        'product_name',
        'product_sku',
        'product_warranty_days',
        'quantity',
        'price',
        'discount',
        'discount_percent',
        'hpp',
        'subtotal_hpp',
        'total',
        'serial_numbers',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'discount' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'hpp' => 'decimal:2',
        'subtotal_hpp' => 'decimal:2',
        'total' => 'decimal:2',
        'product_warranty_days' => 'integer',
        'serial_numbers' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (TransactionItem $item): void {
            if (! $item->product_id) {
                return;
            }

            if ($item->product_name && $item->product_sku && $item->product_warranty_days !== null) {
                return;
            }

            $product = Product::query()->find($item->product_id);

            if (! $product) {
                return;
            }

            $item->fill(static::snapshotForProduct($product));
        });
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function productDisplayName(string $fallback = 'Item'): string
    {
        return (string) ($this->product_name ?? $this->product?->name ?? $fallback);
    }

    public function productDisplaySku(string $fallback = '-'): string
    {
        return (string) ($this->product_sku ?? $this->product?->sku ?? $fallback);
    }

    public function productWarrantyDays(): int
    {
        return (int) ($this->product_warranty_days ?? $this->product?->warranty_days ?? 0);
    }

    public function serialNumberDisplay(): string
    {
        return collect($this->serial_numbers ?? [])
            ->filter(fn ($serialNumber) => is_scalar($serialNumber) && trim((string) $serialNumber) !== '')
            ->map(fn ($serialNumber) => trim((string) $serialNumber))
            ->implode(', ');
    }

    public static function snapshotForProduct(Product $product): array
    {
        return [
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'product_warranty_days' => $product->warranty_days,
        ];
    }
}
