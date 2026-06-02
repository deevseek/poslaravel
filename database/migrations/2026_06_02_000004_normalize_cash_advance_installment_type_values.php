<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('employee_cash_advances')
            ->whereIn('installment_type', ['Potong Payroll', 'potong_payroll', 'payroll'])
            ->update(['installment_type' => 'payroll_deduction']);
    }

    public function down(): void
    {
        // Keep the normalized value. Reintroducing legacy labels would break payroll deduction matching.
    }
};
