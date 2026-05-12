<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Product::query()
            ->select(['id', 'sku'])
            ->orderBy('id')
            ->chunkById(200, function ($products): void {
                foreach ($products as $product) {
                    if (! preg_match('/^[A-Z]{3}-\d{4}-\d{4}$/', (string) $product->sku)) {
                        continue;
                    }

                    $newSku = Product::appendEan13CheckDigit(str_pad((string) $product->id, 12, '0', STR_PAD_LEFT));

                    if ($product->sku !== $newSku) {
                        Product::whereKey($product->id)->update(['sku' => $newSku]);
                    }
                }
            });
    }

    public function down(): void
    {
        // irreversible
    }
};
