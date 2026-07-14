<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = $this->getConnection();
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('products') || ! $schema->hasColumn('products', 'sku')) {
            return;
        }

        $products = DB::connection($connection)
            ->table('products')
            ->select(['id', 'sku', 'created_at'])
            ->orderBy('id')
            ->get();

        if ($products->isEmpty()) {
            return;
        }

        foreach ($products as $product) {
            if ((int) $product->id > 999999) {
                throw new RuntimeException('Nomor produk SKU EAN-13 sudah mencapai batas maksimum 999999.');
            }
        }

        foreach ($products as $product) {
            DB::connection($connection)
                ->table('products')
                ->where('id', $product->id)
                ->update(['sku' => $this->temporarySku((int) $product->id)]);
        }

        foreach ($products as $product) {
            DB::connection($connection)
                ->table('products')
                ->where('id', $product->id)
                ->update([
                    'sku' => Product::generateSkuForProductNumber(
                        (int) $product->id,
                        $product->created_at ?: now()
                    ),
                ]);
        }
    }

    public function down(): void
    {
        // irreversible: old SKU values are not stored once normalized.
    }

    private function temporarySku(int $productId): string
    {
        return Product::appendEan13CheckDigit('99' . str_pad((string) $productId, 10, '0', STR_PAD_LEFT));
    }
};
