<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WarrantyClaim extends Model
{
    use HasFactory;

    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_DIAGNOSIS = 'diagnosis';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_IN_SERVICE = 'in_service';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'warranty_id',
        'claim_date',
        'technician_notes',
        'status',
        'resolution',
        'approved_by',
        'approved_at',
        'rejected_reason',
        'closed_at',
    ];

    protected $casts = [
        'claim_date' => 'date',
        'approved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_SUBMITTED,
            self::STATUS_DIAGNOSIS,
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_IN_SERVICE,
            self::STATUS_RESOLVED,
            self::STATUS_CLOSED,
        ];
    }

    public static function activeStatuses(): array
    {
        return [
            self::STATUS_SUBMITTED,
            self::STATUS_DIAGNOSIS,
            self::STATUS_APPROVED,
            self::STATUS_IN_SERVICE,
            self::STATUS_RESOLVED,
        ];
    }

    public function warranty(): BelongsTo
    {
        return $this->belongsTo(Warranty::class);
    }

    public function serviceJob(): HasOne
    {
        return $this->hasOne(ServiceJob::class);
    }

    public function service(): HasOne
    {
        return $this->hasOne(Service::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(WarrantyClaimLog::class);
    }

    public function transitionStatus(string $newStatus, ?string $notes = null, ?int $changedBy = null): void
    {
        if ($this->status === $newStatus) {
            return;
        }

        $oldStatus = $this->status;
        $this->update(['status' => $newStatus]);

        $this->logs()->create([
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'changed_by' => $changedBy,
            'notes' => $notes,
        ]);
    }
}
