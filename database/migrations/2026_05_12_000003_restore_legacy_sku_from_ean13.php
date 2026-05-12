<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Product::query()
            ->with('category:id,name')
            ->select(['id', 'category_id', 'sku', 'created_at'])
            ->orderBy('id')
            ->chunkById(200, function ($products): void {
                foreach ($products as $product) {
                    $currentSku = (string) $product->sku;

                    if (! preg_match('/^\d{13}$/', $currentSku)) {
                        continue;
                    }

                    $prefix = $this->buildPrefix($product->category?->name);
                    $year = optional($product->created_at)->format('Y') ?? now()->format('Y');
                    $candidate = sprintf('%s-%s-%04d', $prefix, $year, $product->id);

                    // Pastikan SKU tetap unik apabila pola bentrok.
                    $suffix = 1;
                    while (
                        Product::query()
                            ->where('sku', $candidate)
                            ->whereKeyNot($product->id)
                            ->exists()
                    ) {
                        $candidate = sprintf('%s-%s-%04d-%d', $prefix, $year, $product->id, $suffix);
                        $suffix++;
                    }

                    Product::whereKey($product->id)->update(['sku' => $candidate]);
                }
            });
    }

    public function down(): void
    {
        Product::query()
            ->select(['id', 'sku'])
            ->orderBy('id')
            ->chunkById(200, function ($products): void {
                foreach ($products as $product) {
                    if (! preg_match('/^[A-Z]{3}-\d{4}-\d{4}(?:-\d+)?$/', (string) $product->sku)) {
                        continue;
                    }

                    $ean13 = Product::appendEan13CheckDigit(str_pad((string) $product->id, 12, '0', STR_PAD_LEFT));
                    Product::whereKey($product->id)->update(['sku' => $ean13]);
                }
            });
    }

    private function buildPrefix(?string $categoryName): string
    {
        $categoryName = strtoupper((string) $categoryName);
        $letters = preg_replace('/[^A-Z]/', '', $categoryName) ?? '';

        if ($letters === '') {
            return 'PRD';
        }

        return str_pad(substr($letters, 0, 3), 3, 'X');
    }
};
