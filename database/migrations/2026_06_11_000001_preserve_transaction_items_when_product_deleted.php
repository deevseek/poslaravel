<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->string('product_name')->nullable()->after('product_id');
            $table->string('product_sku')->nullable()->after('product_name');
            $table->unsignedInteger('product_warranty_days')->nullable()->after('product_sku');
        });

        DB::table('transaction_items')
            ->select(['id', 'product_id'])
            ->whereNotNull('product_id')
            ->orderBy('id')
            ->chunkById(500, function ($items): void {
                $products = DB::table('products')
                    ->whereIn('id', $items->pluck('product_id')->filter()->unique()->all())
                    ->get(['id', 'name', 'sku', 'warranty_days'])
                    ->keyBy('id');

                foreach ($items as $item) {
                    $product = $products->get($item->product_id);

                    if (! $product) {
                        continue;
                    }

                    DB::table('transaction_items')
                        ->where('id', $item->id)
                        ->update([
                            'product_name' => $product->name,
                            'product_sku' => $product->sku,
                            'product_warranty_days' => $product->warranty_days,
                        ]);
                }
            });

        Schema::table('transaction_items', function (Blueprint $table) {
            try {
                $table->dropForeign(['product_id']);
            } catch (Throwable) {
                // The constraint may not exist on some local/test databases.
            }
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->change();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            try {
                $table->dropForeign(['product_id']);
            } catch (Throwable) {
                // The constraint may not exist on some local/test databases.
            }
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->dropColumn(['product_name', 'product_sku', 'product_warranty_days']);
        });
    }
};
