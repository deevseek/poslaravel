<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandingPageVisit extends Model
{
    protected $fillable = [
        'visitor_uuid',
        'session_hash',
        'ip_hash',
        'path',
        'query_string',
        'referrer',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'device_type',
        'browser',
        'user_agent',
        'subscription_plan_id',
        'tenant_registration_id',
        'conversion_type',
        'converted_at',
    ];

    protected $casts = [
        'converted_at' => 'datetime',
    ];

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(TenantRegistration::class, 'tenant_registration_id');
    }
}
