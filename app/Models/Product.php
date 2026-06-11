<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'cost_price',
        'avg_cost',
        'price',
        'pricing_mode',
        'margin_percentage',
        'wholesale_price',
        'wholesale_pricing_mode',
        'wholesale_margin_percentage',
        'retail_price',
        'retail_pricing_mode',
        'retail_margin_percentage',
        'stock',
        'warranty_days',
        'description',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'avg_cost' => 'decimal:2',
        'margin_percentage' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'wholesale_margin_percentage' => 'decimal:2',
        'retail_price' => 'decimal:2',
        'retail_margin_percentage' => 'decimal:2',
        'stock' => 'integer',
        'warranty_days' => 'integer',
    ];

    public const PRICING_MODE_MANUAL = 'manual';
    public const PRICING_MODE_PERCENTAGE = 'percentage';

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function transactionItems()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function finances()
    {
        return $this->hasMany(Finance::class, 'reference_id')
            ->where('reference_type', 'Product');
    }

    protected static function booted(): void
    {
        static::deleting(function (Product $product) {
            TransactionItem::where('product_id', $product->id)
                ->where(function ($query): void {
                    $query->whereNull('product_name')
                        ->orWhereNull('product_sku')
                        ->orWhereNull('product_warranty_days');
                })
                ->update([
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'product_warranty_days' => $product->warranty_days,
                ]);

            // Hapus semua stock movements terkait
            StockMovement::where('product_id', $product->id)->delete();

            // Hapus semua finance records terkait
            Finance::where('reference_type', 'Product')
                ->where('reference_id', $product->id)
                ->delete();
        });
    }

    public static function calculateSellingPrice(float $costPrice, float $marginPercentage): float
    {
        return round($costPrice + ($costPrice * $marginPercentage / 100), 2);
    }

    public static function generateSku(?Category $category = null): string
    {
        $nextId = ((int) static::max('id')) + 1;
        $base = str_pad((string) $nextId, 12, '0', STR_PAD_LEFT);

        return static::appendEan13CheckDigit($base);
    }

    public static function appendEan13CheckDigit(string $baseTwelveDigits): string
    {
        $digits = preg_replace('/\D/', '', $baseTwelveDigits) ?? '';
        $digits = str_pad(substr($digits, -12), 12, '0', STR_PAD_LEFT);

        $sum = 0;

        foreach (str_split($digits) as $index => $digit) {
            $weight = (($index + 1) % 2 === 0) ? 3 : 1;
            $sum += ((int) $digit) * $weight;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        return $digits . $checkDigit;
    }
}
