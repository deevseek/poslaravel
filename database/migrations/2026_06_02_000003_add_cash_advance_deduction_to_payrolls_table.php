<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            if (! Schema::hasColumn('payrolls', 'cash_advance_deduction')) {
                $table->decimal('cash_advance_deduction', 15, 2)->default(0)->after('deduction');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            if (Schema::hasColumn('payrolls', 'cash_advance_deduction')) {
                $table->dropColumn('cash_advance_deduction');
            }
        });
    }
};
