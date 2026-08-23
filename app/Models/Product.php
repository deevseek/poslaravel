<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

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

    public function serialNumbers()
    {
        return $this->hasMany(ProductSerialNumber::class)->orderBy('serial_number');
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
        return static::generateSkuForProductNumber(static::nextSkuProductNumber());
    }

    public static function generateSkuForProductNumber(int $productNumber, mixed $date = null): string
    {
        return static::appendEan13CheckDigit(static::buildEan13Base($productNumber, $date));
    }

    public static function buildEan13Base(int $productNumber, mixed $date = null): string
    {
        if ($productNumber < 1 || $productNumber > 999999) {
            throw new InvalidArgumentException('Nomor produk SKU EAN-13 harus berada di antara 1 sampai 999999.');
        }

        $date = $date ?: now();
        $datePart = $date instanceof \DateTimeInterface
            ? $date->format('dmy')
            : date('dmy', strtotime((string) $date));

        return $datePart . str_pad((string) $productNumber, 6, '0', STR_PAD_LEFT);
    }

    public static function nextSkuProductNumber(): int
    {
        $nextProductNumber = max(((int) static::max('id')) + 1, static::maxSkuProductNumber() + 1);

        while (static::skuProductNumberExists($nextProductNumber)) {
            $nextProductNumber++;
        }

        if ($nextProductNumber > 999999) {
            throw new InvalidArgumentException('Nomor produk SKU EAN-13 sudah mencapai batas maksimum 999999.');
        }

        return $nextProductNumber;
    }

    public static function maxSkuProductNumber(): int
    {
        return (int) static::query()
            ->whereRaw('sku REGEXP ?', ['^[0-9]{13}$'])
            ->selectRaw('MAX(CAST(SUBSTRING(sku, 7, 6) AS UNSIGNED)) as max_product_number')
            ->value('max_product_number');
    }

    public static function skuProductNumber(?string $sku): ?int
    {
        if (! preg_match('/^[0-9]{13}$/', (string) $sku)) {
            return null;
        }

        return (int) substr((string) $sku, 6, 6);
    }

    public static function skuProductNumberExists(int|string|null $productNumberOrSku, ?int $exceptProductId = null): bool
    {
        $productNumber = is_string($productNumberOrSku)
            ? static::skuProductNumber($productNumberOrSku)
            : $productNumberOrSku;

        if ($productNumber === null) {
            return false;
        }

        $productNumber = (int) $productNumber;

        return static::query()
            ->whereRaw('sku REGEXP ?', ['^[0-9]{13}$'])
            ->whereRaw('CAST(SUBSTRING(sku, 7, 6) AS UNSIGNED) = ?', [$productNumber])
            ->when($exceptProductId !== null, fn ($query) => $query->whereKeyNot($exceptProductId))
            ->exists();
    }


    public static function rebuildStoredSkusToEan13(): int
    {
        $products = static::query()
            ->select(['id', 'sku', 'created_at'])
            ->orderBy('id')
            ->get();

        $updates = [];

        foreach ($products as $product) {
            $sku = static::generateSkuForProductNumber((int) $product->id, $product->created_at ?: now());

            if ((string) $product->sku !== $sku) {
                $updates[(int) $product->id] = $sku;
            }
        }

        if ($updates === []) {
            return 0;
        }

        static::query()->getConnection()->transaction(function () use ($updates): void {
            foreach (array_keys($updates) as $productId) {
                static::query()
                    ->whereKey($productId)
                    ->update(['sku' => static::temporarySkuForRebuild((int) $productId)]);
            }

            foreach ($updates as $productId => $sku) {
                static::query()
                    ->whereKey($productId)
                    ->update(['sku' => $sku]);
            }
        });

        return count($updates);
    }

    public static function temporarySkuForRebuild(int $productId): string
    {
        return static::appendEan13CheckDigit('99' . str_pad((string) $productId, 10, '0', STR_PAD_LEFT));
    }

    public static function barcodeEan13Value(?string $sku, int $productId, mixed $date = null): string
    {
        $sku = trim((string) $sku);

        if (preg_match('/^[0-9]{13}$/', $sku) === 1 && static::hasValidEan13CheckDigit($sku)) {
            return $sku;
        }

        return static::generateSkuForProductNumber($productId, $date);
    }

    public static function ean13SvgDataUri(string $value, int $barWidth = 2, int $barHeight = 72, bool $includeText = true): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (! preg_match('/^[0-9]{13}$/', $digits) || ! static::hasValidEan13CheckDigit($digits)) {
            $digits = static::appendEan13CheckDigit($digits);
        }

        $leftOdd = [
            '0' => '0001101', '1' => '0011001', '2' => '0010011', '3' => '0111101', '4' => '0100011',
            '5' => '0110001', '6' => '0101111', '7' => '0111011', '8' => '0110111', '9' => '0001011',
        ];
        $leftEven = [
            '0' => '0100111', '1' => '0110011', '2' => '0011011', '3' => '0100001', '4' => '0011101',
            '5' => '0111001', '6' => '0000101', '7' => '0010001', '8' => '0001001', '9' => '0010111',
        ];
        $right = [
            '0' => '1110010', '1' => '1100110', '2' => '1101100', '3' => '1000010', '4' => '1011100',
            '5' => '1001110', '6' => '1010000', '7' => '1000100', '8' => '1001000', '9' => '1110100',
        ];
        $parity = [
            '0' => 'OOOOOO', '1' => 'OOEOEE', '2' => 'OOEEOE', '3' => 'OOEEEO', '4' => 'OEOOEE',
            '5' => 'OEEOOE', '6' => 'OEEEOO', '7' => 'OEOEOE', '8' => 'OEOEEO', '9' => 'OEEOEO',
        ];

        $bits = '101';
        $firstDigit = $digits[0];

        for ($index = 1; $index <= 6; $index++) {
            $digit = $digits[$index];
            $bits .= $parity[$firstDigit][$index - 1] === 'O' ? $leftOdd[$digit] : $leftEven[$digit];
        }

        $bits .= '01010';

        for ($index = 7; $index <= 12; $index++) {
            $bits .= $right[$digits[$index]];
        }

        $bits .= '101';

        $quietZone = 10;
        $width = (strlen($bits) + ($quietZone * 2)) * $barWidth;
        $textHeight = $includeText ? 22 : 0;
        $height = $barHeight + $textHeight;
        $bars = '';

        foreach (str_split($bits) as $index => $bit) {
            if ($bit !== '1') {
                continue;
            }

            $x = ($quietZone + $index) * $barWidth;
            $bars .= '<rect x="' . $x . '" y="0" width="' . $barWidth . '" height="' . $barHeight . '"/>';
        }

        $text = $includeText
            ? '<text x="50%" y="' . ($barHeight + 16) . '" text-anchor="middle" font-family="Arial, sans-serif" font-size="16">' . htmlspecialchars($digits, ENT_QUOTES, 'UTF-8') . '</text>'
            : '';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '"><rect width="100%" height="100%" fill="#fff"/><g fill="#000">' . $bars . '</g>' . $text . '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public static function hasValidEan13CheckDigit(string $digits): bool
    {
        $digits = preg_replace('/\D/', '', $digits) ?? '';

        if (! preg_match('/^[0-9]{13}$/', $digits)) {
            return false;
        }

        return static::appendEan13CheckDigit(substr($digits, 0, 12)) === $digits;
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
