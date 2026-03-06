<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_product_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('print_products')->cascadeOnDelete();
            $table->string('component_name');
            $table->enum('component_type', ['printing', 'material', 'finishing', 'inventory'])->index();
            $table->foreignId('material_id')->nullable()->constrained('print_materials')->nullOnDelete();
            $table->decimal('quantity', 14, 4)->default(1);
            $table->decimal('cost', 15, 2)->default(0);
            $table->timestamps();

            $table->index(['product_id', 'component_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_product_components');
    }
};
