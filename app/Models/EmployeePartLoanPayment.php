<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePartLoanPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_part_loan_id', 'payroll_id', 'finance_id', 'payment_date', 'amount', 'payment_method', 'note', 'created_by',
    ];

    protected $casts = ['payment_date' => 'date', 'amount' => 'decimal:2'];

    public function employeePartLoan(): BelongsTo { return $this->belongsTo(EmployeePartLoan::class); }
    public function payroll(): BelongsTo { return $this->belongsTo(Payroll::class); }
    public function finance(): BelongsTo { return $this->belongsTo(Finance::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
