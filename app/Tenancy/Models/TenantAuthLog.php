<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantAuthLog extends Model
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
        'event',
        'guard',
        'ip_address',
        'user_agent',
        'occurred_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
