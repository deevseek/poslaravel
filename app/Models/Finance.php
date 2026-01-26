<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Finance extends Model
{
    use HasFactory;

    protected $fillable = [
        'cash_session_id',
        'type',
        'category',
        'nominal',
        'note',
        'recorded_at',
        'reference_id',
        'reference_type',
        'source',
        'created_by',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'recorded_at' => 'date',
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
