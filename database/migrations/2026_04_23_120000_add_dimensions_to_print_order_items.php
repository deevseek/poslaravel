<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_order_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('print_order_items', 'dimension_p')) {
                $table->decimal('dimension_p', 12, 4)->nullable()->after('qty');
            }

            if (! Schema::hasColumn('print_order_items', 'dimension_l')) {
                $table->decimal('dimension_l', 12, 4)->nullable()->after('dimension_p');
            }
        });
    }

    public function down(): void
    {
        Schema::table('print_order_items', function (Blueprint $table): void {
            if (Schema::hasColumn('print_order_items', 'dimension_l')) {
                $table->dropColumn('dimension_l');
            }

            if (Schema::hasColumn('print_order_items', 'dimension_p')) {
                $table->dropColumn('dimension_p');
            }
        });
    }
};
