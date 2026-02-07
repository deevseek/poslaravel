<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('document_number')->nullable()->unique();
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->date('counted_at');
            $table->dateTime('finalized_at')->nullable();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('total_products')->default(0);
            $table->unsignedInteger('total_in')->default(0);
            $table->unsignedInteger('total_out')->default(0);
            $table->decimal('total_value', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opnames');
    }
};
