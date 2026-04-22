<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_products', function (Blueprint $table): void {
            if (! Schema::hasColumn('print_products', 'product_code')) {
                $table->string('product_code', 50)->nullable()->after('category');
            }
            if (! Schema::hasColumn('print_products', 'product_size')) {
                $table->string('product_size', 100)->nullable()->after('product_code');
            }
            if (! Schema::hasColumn('print_products', 'production_system')) {
                $table->enum('production_system', ['ps', 'pl'])->nullable()->after('ink_type');
            }
            if (! Schema::hasColumn('print_products', 'price_calculation_mode')) {
                $table->enum('price_calculation_mode', ['qty', 'pxl'])->nullable()->after('production_system');
            }
            if (! Schema::hasColumn('print_products', 'hpp_value')) {
                $table->decimal('hpp_value', 15, 2)->default(0)->after('base_price');
            }
            if (! Schema::hasColumn('print_products', 'general_min_qty')) {
                $table->unsignedInteger('general_min_qty')->default(1)->after('hpp_value');
            }
            if (! Schema::hasColumn('print_products', 'reseller_min_qty')) {
                $table->unsignedInteger('reseller_min_qty')->default(1)->after('general_min_qty');
            }
            if (! Schema::hasColumn('print_products', 'reseller_price')) {
                $table->decimal('reseller_price', 15, 2)->default(0)->after('reseller_min_qty');
            }
        });
    }

    public function down(): void
    {
        Schema::table('print_products', function (Blueprint $table): void {
            $columns = [
                'product_code',
                'product_size',
                'production_system',
                'price_calculation_mode',
                'hpp_value',
                'general_min_qty',
                'reseller_min_qty',
                'reseller_price',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('print_products', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
