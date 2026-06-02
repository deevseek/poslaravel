<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeCashAdvance extends Model
{
    use HasFactory;

    public const INSTALLMENT_TYPE_PAYROLL_DEDUCTION = 'payroll_deduction';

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

    public static function normalizeInstallmentType(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));
        $normalized = str_replace([' ', '-'], '_', $normalized);

        return match ($normalized) {
            'potong_payroll', 'payroll', self::INSTALLMENT_TYPE_PAYROLL_DEDUCTION => self::INSTALLMENT_TYPE_PAYROLL_DEDUCTION,
            default => $value,
        };
    }

    public function setInstallmentTypeAttribute(?string $value): void
    {
        $this->attributes['installment_type'] = self::normalizeInstallmentType($value);
    }

    public function scopeActiveForPayroll($query, ?string $payDate = null)
    {
        return $query->whereIn('status', [self::STATUS_DISBURSED, self::STATUS_PARTIALLY_PAID])
            ->where('installment_type', self::INSTALLMENT_TYPE_PAYROLL_DEDUCTION)
            ->where('remaining_amount', '>', 0)
            ->when($payDate, fn ($payrollQuery) => $payrollQuery->whereDate('disbursement_date', '<=', $payDate));
    }
}
