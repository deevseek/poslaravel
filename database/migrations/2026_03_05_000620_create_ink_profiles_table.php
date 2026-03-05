<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ink_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('printer_type');
            $table->string('ink_type')->index();
            $table->decimal('ink_ml_per_m2', 10, 4);
            $table->decimal('cost_per_ml', 15, 2);
            $table->timestamps();

            $table->index(['printer_type', 'ink_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ink_profiles');
    }
};
