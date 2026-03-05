<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_materials', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('material_type')->index();
            $table->decimal('width_cm', 10, 2)->nullable();
            $table->decimal('length_cm', 10, 2)->nullable();
            $table->decimal('stock_qty', 12, 2)->default(0);
            $table->enum('unit', ['meter', 'lembar', 'roll'])->default('meter');
            $table->decimal('cost_per_unit', 15, 2)->default(0);
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('inventory_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->timestamps();

            $table->index(['material_type', 'unit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_materials');
    }
};
