<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Product::query()
            ->select(['id', 'sku', 'created_at'])
            ->orderBy('id')
            ->chunkById(200, function ($products): void {
                foreach ($products as $product) {
                    $sku = Product::generateSkuForProductNumber(
                        (int) $product->id,
                        $product->created_at ?: now()
                    );

                    if ($product->sku !== $sku) {
                        Product::whereKey($product->id)->update(['sku' => $sku]);
                    }
                }
            });
    }

    public function down(): void
    {
        // irreversible: old SKU values are not stored once normalized.
    }
};
