<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->constrained('print_products')->cascadeOnDelete();
            $table->decimal('width', 12, 2);
            $table->decimal('height', 12, 2);
            $table->enum('unit', ['mm', 'cm', 'm'])->default('cm');
            $table->unsignedInteger('qty');
            $table->foreignId('material_id')->nullable()->constrained('print_materials')->nullOnDelete();
            $table->foreignId('ink_profile_id')->nullable()->constrained('ink_profiles')->nullOnDelete();
            $table->enum('status', ['draft', 'design', 'production', 'printing', 'finishing', 'completed', 'cancelled'])
                ->default('draft')
                ->index();
            $table->decimal('total_area', 14, 4)->default(0);
            $table->decimal('total_material_usage', 14, 4)->default(0);
            $table->decimal('estimated_ink_usage', 14, 4)->default(0);
            $table->decimal('material_cost', 15, 2)->default(0);
            $table->decimal('ink_cost', 15, 2)->default(0);
            $table->decimal('finishing_cost', 15, 2)->default(0);
            $table->decimal('operator_cost', 15, 2)->default(0);
            $table->decimal('production_cost', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->decimal('profit', 15, 2)->default(0);
            $table->unsignedInteger('items_per_sheet')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_orders');
    }
};
