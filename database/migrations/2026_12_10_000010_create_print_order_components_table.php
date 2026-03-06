<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_order_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('print_order_id')->constrained('print_orders')->cascadeOnDelete();
            $table->foreignId('print_product_component_id')->nullable()->constrained('print_product_components')->nullOnDelete();
            $table->string('component_name');
            $table->enum('component_type', ['printing', 'material', 'finishing', 'inventory'])->index();
            $table->foreignId('material_id')->nullable()->constrained('print_materials')->nullOnDelete();
            $table->decimal('quantity', 14, 4)->default(1);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_order_components');
    }
};
