<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Service extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DIKERJAKAN = 'dikerjakan';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIAMBIL = 'diambil';
    public const STATUS_BATAL = 'batal';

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
        'deposit',
        'service_fee',
        'warranty_days',
        'status',
        'received_at',
        'picked_up_at',
    ];

    protected $casts = [
        'deposit' => 'decimal:2',
        'service_fee' => 'decimal:2',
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

    public function totalItems(): float
    {
        return (float) $this->items()->sum('total');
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
}
