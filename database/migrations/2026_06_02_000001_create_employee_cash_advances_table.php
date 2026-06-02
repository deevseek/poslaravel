<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_cash_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('kasbon_number')->unique();
            $table->date('request_date');
            $table->date('approved_date')->nullable();
            $table->date('rejected_date')->nullable();
            $table->date('disbursement_date')->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('remaining_amount', 15, 2)->default(0);
            $table->decimal('installment_amount', 15, 2)->nullable();
            $table->string('installment_type')->default('payroll_deduction');
            $table->string('status')->default('pending');
            $table->text('reason')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('employee_id');
            $table->index('status');
            $table->index('request_date');
            $table->index('disbursement_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_cash_advances');
    }
};
