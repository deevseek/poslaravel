<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_cash_advance_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_cash_advance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payroll_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('finance_id')->nullable()->constrained('finances')->nullOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('payroll_id');
            $table->index('finance_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_cash_advance_payments');
    }
};
