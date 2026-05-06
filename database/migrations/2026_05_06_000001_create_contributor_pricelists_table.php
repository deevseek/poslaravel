<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contributor_pricelists', function (Blueprint $table) {
            $table->id();
            $table->string('importer_name', 120);
            $table->string('product_name', 160);
            $table->string('sku', 100)->nullable();
            $table->string('unit', 50)->nullable();
            $table->decimal('price', 15, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contributor_pricelists');
    }
};
