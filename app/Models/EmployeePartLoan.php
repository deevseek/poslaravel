<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeePartLoan extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_PAID = 'paid';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_CANCELLED = 'cancelled';
    public const INSTALLMENT_PAYROLL = 'payroll_deduction';
    public const INSTALLMENT_MANUAL = 'manual';

    protected $fillable = [
        'loan_number', 'employee_id', 'request_date', 'approved_date', 'rejected_date', 'issued_date', 'returned_date',
        'total_cost_price', 'total_charge_price', 'remaining_amount', 'installment_amount', 'installment_type', 'status',
        'purpose', 'note', 'approved_by', 'rejected_by', 'issued_by', 'returned_by', 'created_by',
    ];

    protected $casts = [
        'request_date' => 'date', 'approved_date' => 'date', 'rejected_date' => 'date', 'issued_date' => 'date', 'returned_date' => 'date',
        'total_cost_price' => 'decimal:2', 'total_charge_price' => 'decimal:2', 'remaining_amount' => 'decimal:2', 'installment_amount' => 'decimal:2',
    ];

    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function items(): HasMany { return $this->hasMany(EmployeePartLoanItem::class); }
    public function payments(): HasMany { return $this->hasMany(EmployeePartLoanPayment::class); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function rejectedBy(): BelongsTo { return $this->belongsTo(User::class, 'rejected_by'); }
    public function issuedBy(): BelongsTo { return $this->belongsTo(User::class, 'issued_by'); }
    public function returnedBy(): BelongsTo { return $this->belongsTo(User::class, 'returned_by'); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
