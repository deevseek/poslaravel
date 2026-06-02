<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_part_loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_number')->unique();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('request_date');
            $table->date('approved_date')->nullable();
            $table->date('rejected_date')->nullable();
            $table->date('issued_date')->nullable();
            $table->date('returned_date')->nullable();
            $table->decimal('total_cost_price', 15, 2)->default(0);
            $table->decimal('total_charge_price', 15, 2)->default(0);
            $table->decimal('remaining_amount', 15, 2)->default(0);
            $table->decimal('installment_amount', 15, 2)->nullable();
            $table->string('installment_type')->default('payroll_deduction');
            $table->string('status')->default('pending');
            $table->text('purpose')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('employee_id');
            $table->index('status');
            $table->index('request_date');
            $table->index('issued_date');
        });

        Schema::create('employee_part_loan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_part_loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('qty');
            $table->decimal('cost_price', 15, 2)->default(0);
            $table->decimal('charge_price', 15, 2)->default(0);
            $table->decimal('subtotal_cost', 15, 2)->default(0);
            $table->decimal('subtotal_charge', 15, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index('employee_part_loan_id');
            $table->index('product_id');
        });

        Schema::create('employee_part_loan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_part_loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payroll_id')->nullable()->constrained('payrolls')->nullOnDelete();
            $table->foreignId('finance_id')->nullable()->constrained('finances')->nullOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('employee_part_loan_id');
            $table->index('payroll_id');
            $table->index('finance_id');
            $table->index('payment_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_part_loan_payments');
        Schema::dropIfExists('employee_part_loan_items');
        Schema::dropIfExists('employee_part_loans');
    }
};
