<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantScreenshotLog extends Model
{
    use HasFactory;

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }

    protected $fillable = [
        'tenant_id',
        'tenant_user_id',
        'user_name',
        'user_email',
        'outlet_name',
        'route_name',
        'page_url',
        'detection_type',
        'metadata',
        'ip_address',
        'user_agent',
        'occurred_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
