<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            if (! Schema::hasColumn('payrolls', 'part_loan_deduction')) {
                $table->decimal('part_loan_deduction', 15, 2)->default(0)->after('cash_advance_deduction');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            if (Schema::hasColumn('payrolls', 'part_loan_deduction')) {
                $table->dropColumn('part_loan_deduction');
            }
        });
    }
};
