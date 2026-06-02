<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'period_start',
        'period_end',
        'pay_date',
        'base_salary',
        'allowance',
        'deduction',
        'cash_advance_deduction',
        'part_loan_deduction',
        'total',
        'note',
        'created_by',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'pay_date' => 'date',
        'base_salary' => 'decimal:2',
        'allowance' => 'decimal:2',
        'deduction' => 'decimal:2',
        'cash_advance_deduction' => 'decimal:2',
        'part_loan_deduction' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function partLoanPayments()
    {
        return $this->hasMany(EmployeePartLoanPayment::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function cashAdvancePayments(): HasMany
    {
        return $this->hasMany(EmployeeCashAdvancePayment::class);
    }
}
