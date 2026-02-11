<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warranty extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_IN_SERVICE = 'in_service';
    public const STATUS_CLAIMED = 'claimed';
    public const STATUS_EXPIRED = 'expired';

    public const TYPE_PRODUCT = 'product';
    public const TYPE_SERVICE = 'service';

    protected $fillable = [
        'type',
        'reference_id',
        'customer_id',
        'start_date',
        'end_date',
        'description',
        'status',
        'max_claims',
        'claims_used',
        'coverage_json',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'coverage_json' => 'array',
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_ACTIVE,
            self::STATUS_IN_SERVICE,
            self::STATUS_CLAIMED,
            self::STATUS_EXPIRED,
        ];
    }

    public static function types(): array
    {
        return [
            self::TYPE_PRODUCT,
            self::TYPE_SERVICE,
        ];
    }

    public static function refreshExpired(): void
    {
        static::where('status', '!=', self::STATUS_EXPIRED)
            ->whereDate('end_date', '<', now()->toDateString())
            ->update(['status' => self::STATUS_EXPIRED]);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    public function canBeClaimed(): bool
    {
        if (! in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_CLAIMED], true)) {
            return false;
        }

        if ($this->max_claims === null) {
            return true;
        }

        return $this->claims_used < $this->max_claims;
    }

    public function statusAfterClaimUsage(int $claimsUsed): string
    {
        if ($this->max_claims === null) {
            return self::STATUS_ACTIVE;
        }

        return $claimsUsed < $this->max_claims
            ? self::STATUS_ACTIVE
            : self::STATUS_CLAIMED;
    }

    public function lockForService(): void
    {
        if ($this->status !== self::STATUS_IN_SERVICE) {
            $this->update(['status' => self::STATUS_IN_SERVICE]);
        }
    }
}
