<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class Service extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DIKERJAKAN = 'dikerjakan';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIAMBIL = 'diambil';
    public const STATUS_BATAL = 'batal';

    public const PHOTO_EDITABLE_STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_DIKERJAKAN,
    ];

    public const DETAIL_LOCKED_STATUSES = [
        self::STATUS_SELESAI,
        self::STATUS_DIAMBIL,
        self::STATUS_BATAL,
    ];

    public const STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_DIKERJAKAN,
        self::STATUS_SELESAI,
        self::STATUS_DIAMBIL,
        self::STATUS_BATAL,
    ];

    protected $fillable = [
        'customer_id',
        'warranty_claim_id',
        'transaction_id',
        'device',
        'model',
        'serial_number',
        'accessories',
        'complaint',
        'diagnosis',
        'notes',
        'technician_name',
        'deposit',
        'service_fee',
        'tax_rate',
        'tax_amount',
        'warranty_days',
        'status',
        'received_at',
        'picked_up_at',
    ];

    protected $casts = [
        'deposit' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'warranty_days' => 'integer',
        'received_at' => 'datetime',
        'picked_up_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function warrantyClaim(): BelongsTo
    {
        return $this->belongsTo(WarrantyClaim::class);
    }

    public function serviceWarranty(): HasOne
    {
        return $this->hasOne(Warranty::class, 'reference_id')
            ->where('type', Warranty::TYPE_SERVICE);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceItem::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ServiceLog::class)->latest();
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ServicePhoto::class)->latest();
    }

    public function canManagePhotos(): bool
    {
        return in_array($this->status, self::PHOTO_EDITABLE_STATUSES, true);
    }

    public function isDetailLocked(): bool
    {
        return in_array($this->status, self::DETAIL_LOCKED_STATUSES, true);
    }

    public function totalItems(): float
    {
        return (float) $this->items()->sum('total');
    }


    public function subtotalBeforeTax(): float
    {
        return round($this->totalItems() + (float) $this->service_fee, 2);
    }

    public function taxBaseAmount(): float
    {
        $subtotal = $this->subtotalBeforeTax();
        $taxRate = max(0, min(100, (float) $this->tax_rate));

        if ($taxRate <= 0 || $subtotal <= 0) {
            return $subtotal;
        }

        return round($subtotal * (100 / (100 + $taxRate)), 2);
    }

    public function calculatedTaxAmount(): float
    {
        return round(max($this->subtotalBeforeTax() - $this->taxBaseAmount(), 0), 2);
    }

    public function grandTotal(): float
    {
        return round($this->subtotalBeforeTax(), 2);
    }

    public function addLog(string $message): void
    {
        $this->logs()->create([
            'message' => $message,
            'user_id' => Auth::id(),
        ]);
    }

    public function getServiceNumberAttribute(): string
    {
        $date = $this->created_at ?? $this->received_at;

        if ($date instanceof \Illuminate\Support\Carbon) {
            return sprintf('SVC-%s-%04d', $date->format('Ymd'), $this->id);
        }

        if (is_string($date)) {
            $parsed = \Illuminate\Support\Carbon::make($date);
            if ($parsed) {
                return sprintf('SVC-%s-%04d', $parsed->format('Ymd'), $this->id);
            }
        }

        $fallbackDate = $date instanceof \DateTimeInterface ? $date : now();

        return sprintf('SVC-%s-%04d', $fallbackDate->format('Ymd'), $this->id);
    }

    public function serviceEndedAt(): ?Carbon
    {
        if ($this->status === self::STATUS_DIAMBIL) {
            return $this->picked_up_at ?? $this->updated_at;
        }

        if ($this->status === self::STATUS_BATAL) {
            return $this->updated_at;
        }

        return null;
    }

    public function serviceDurationDays(): ?int
    {
        $startedAt = $this->received_at ?? $this->created_at;

        if (! $startedAt instanceof Carbon) {
            return null;
        }

        $endedAt = $this->serviceEndedAt() ?? now();

        return $startedAt->copy()->startOfDay()->diffInDays($endedAt->copy()->startOfDay());
    }

    public function warrantyRemainingDays(): ?int
    {
        $warranty = $this->serviceWarranty;

        if (! $warranty || ! $warranty->end_date) {
            return null;
        }

        $today = now()->startOfDay();
        $endDate = $warranty->end_date->copy()->startOfDay();

        if ($endDate->lt($today) || $warranty->status === Warranty::STATUS_EXPIRED) {
            return 0;
        }

        return $today->diffInDays($endDate);
    }

    public function isServiceWarrantyClaimable(): bool
    {
        $warranty = $this->serviceWarranty;

        if (! $warranty || ! $warranty->end_date) {
            return false;
        }

        return ! $warranty->end_date->copy()->startOfDay()->lt(now()->startOfDay())
            && $warranty->canBeClaimed();
    }

    public function serviceWarrantyStatusLabel(): string
    {
        if ($this->warranty_days <= 0) {
            return 'Tidak ada garansi';
        }

        if (! $this->serviceWarranty) {
            return $this->status === self::STATUS_DIAMBIL
                ? 'Garansi belum dibuat'
                : 'Aktif setelah diambil';
        }

        $remainingDays = $this->warrantyRemainingDays();

        if ($remainingDays === null) {
            return 'Tanggal garansi belum tersedia';
        }

        if ($remainingDays <= 0 && ! $this->isServiceWarrantyClaimable()) {
            return 'Garansi habis';
        }

        return $remainingDays . ' hari lagi';
    }
}
