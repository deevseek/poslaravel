<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeCashAdvance extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_DISBURSED = 'disbursed';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'employee_id',
        'kasbon_number',
        'request_date',
        'approved_date',
        'rejected_date',
        'disbursement_date',
        'amount',
        'remaining_amount',
        'installment_amount',
        'installment_type',
        'status',
        'reason',
        'note',
        'approved_by',
        'rejected_by',
        'disbursed_by',
        'created_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'approved_date' => 'date',
        'rejected_date' => 'date',
        'disbursement_date' => 'date',
        'amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'installment_amount' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(EmployeeCashAdvancePayment::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function disbursedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActiveForPayroll($query)
    {
        return $query->whereIn('status', [self::STATUS_DISBURSED, self::STATUS_PARTIALLY_PAID])
            ->where('installment_type', 'payroll_deduction')
            ->where('remaining_amount', '>', 0);
    }
}
