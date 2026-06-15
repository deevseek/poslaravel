<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantReverseEngineeringAnalysis extends Model
{
    use HasFactory;

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }

    protected $fillable = [
        'tenant_id',
        'risk_score',
        'risk_level',
        'status',
        'signals',
        'ai_summary',
        'recommendations',
        'analyzed_from',
        'analyzed_until',
    ];

    protected $casts = [
        'signals' => 'array',
        'recommendations' => 'array',
        'analyzed_from' => 'datetime',
        'analyzed_until' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
