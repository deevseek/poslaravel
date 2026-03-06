<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_orders', function (Blueprint $table): void {
            $table->decimal('inventory_cost', 15, 2)->default(0)->after('ink_cost');
        });
    }

    public function down(): void
    {
        Schema::table('print_orders', function (Blueprint $table): void {
            $table->dropColumn('inventory_cost');
        });
    }
};
