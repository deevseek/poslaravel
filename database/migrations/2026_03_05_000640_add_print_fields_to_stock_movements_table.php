<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->foreignId('print_material_id')->nullable()->after('product_id')->constrained('print_materials')->nullOnDelete();
            $table->foreignId('print_order_id')->nullable()->after('reference')->constrained('print_orders')->nullOnDelete();
            $table->string('movement_type')->nullable()->after('source')->index();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('print_material_id');
            $table->dropConstrainedForeignId('print_order_id');
            $table->dropColumn('movement_type');
        });
    }
};
