<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Finance extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (self $finance): void {
            $category = (string) ($finance->category ?? '');
            $type = (string) ($finance->type ?? '');

            if (
                stripos($category, 'persediaan') !== false
                || strcasecmp($type, 'inventory') === 0
                || strcasecmp($type, 'persediaan') === 0
            ) {
                throw new \InvalidArgumentException('Transaksi persediaan tidak boleh disimpan ke tabel keuangan.');
            }
        });
    }

    protected $fillable = [
        'cash_session_id',
        'type',
        'category',
        'nominal',
        'note',
        'photo_path',
        'recorded_at',
        'impact_cash',
        'reference_id',
        'reference_type',
        'source',
        'debt_direction',
        'created_by',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'recorded_at' => 'date',
        'impact_cash' => 'boolean',
    ];

    public function scopeWithoutProductAssets(Builder $query): Builder
    {
        return $query->where(function (Builder $builder) {
            $builder->whereNull('reference_type')
                ->orWhere('reference_type', '!=', 'Product');
        });
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }
}
