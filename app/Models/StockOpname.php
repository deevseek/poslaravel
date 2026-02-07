<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use App\Models\User;

class StockOpname extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_FINAL = 'final';

    protected $fillable = [
        'document_number',
        'status',
        'counted_at',
        'finalized_at',
        'user_id',
        'total_products',
        'total_in',
        'total_out',
        'total_value',
    ];

    protected $casts = [
        'counted_at' => 'date',
        'finalized_at' => 'datetime',
        'total_products' => 'integer',
        'total_in' => 'integer',
        'total_out' => 'integer',
        'total_value' => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    public function logs()
    {
        return $this->hasMany(StockOpnameLog::class)->latest();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function generateDocumentNumber(Carbon $date): string
    {
        $sequence = static::whereDate('finalized_at', $date->toDateString())->count() + 1;
        $prefix = $date->format('Ymd');

        return sprintf('OPN-%s-%04d', $prefix, $sequence);
    }
}
