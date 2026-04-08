<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('wholesale_price', 12, 2)->nullable()->after('margin_percentage');
            $table->enum('wholesale_pricing_mode', ['manual', 'percentage'])->default('manual')->after('wholesale_price');
            $table->decimal('wholesale_margin_percentage', 5, 2)->nullable()->after('wholesale_pricing_mode');
            $table->decimal('retail_price', 12, 2)->nullable()->after('wholesale_margin_percentage');
            $table->enum('retail_pricing_mode', ['manual', 'percentage'])->default('manual')->after('retail_price');
            $table->decimal('retail_margin_percentage', 5, 2)->nullable()->after('retail_pricing_mode');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'wholesale_price',
                'wholesale_pricing_mode',
                'wholesale_margin_percentage',
                'retail_price',
                'retail_pricing_mode',
                'retail_margin_percentage',
            ]);
        });
    }
};
