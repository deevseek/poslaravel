<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_products', function (Blueprint $table): void {
            if (! Schema::hasColumn('print_products', 'reseller_besar_price')) {
                $table->decimal('reseller_besar_price', 15, 2)->default(0)->after('reseller_price');
            }

            if (! Schema::hasColumn('print_products', 'reseller_kecil_price')) {
                $table->decimal('reseller_kecil_price', 15, 2)->default(0)->after('reseller_besar_price');
            }
        });

        DB::table('print_products')->update([
            'reseller_besar_price' => DB::raw('reseller_price'),
            'reseller_kecil_price' => DB::raw('reseller_price'),
        ]);
    }

    public function down(): void
    {
        Schema::table('print_products', function (Blueprint $table): void {
            $columns = array_filter([
                Schema::hasColumn('print_products', 'reseller_besar_price') ? 'reseller_besar_price' : null,
                Schema::hasColumn('print_products', 'reseller_kecil_price') ? 'reseller_kecil_price' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
