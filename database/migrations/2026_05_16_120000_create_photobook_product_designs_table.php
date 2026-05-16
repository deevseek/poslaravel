<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('photobook_product_designs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('photobook_product_id')->constrained('photobook_products')->cascadeOnDelete();
            $table->foreignId('contributor_design_id')->constrained('photobook_contributor_designs')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['photobook_product_id', 'contributor_design_id'], 'pb_product_design_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photobook_product_designs');
    }
};
