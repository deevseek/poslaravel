<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeCashAdvancePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_cash_advance_id',
        'payroll_id',
        'finance_id',
        'payment_date',
        'amount',
        'payment_method',
        'note',
        'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function cashAdvance(): BelongsTo
    {
        return $this->belongsTo(EmployeeCashAdvance::class, 'employee_cash_advance_id');
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function finance(): BelongsTo
    {
        return $this->belongsTo(Finance::class);
    }
}
