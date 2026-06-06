<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfessionalServiceLead extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'business_name',
        'business_type',
        'phone',
        'email',
        'city',
        'monthly_service_orders',
        'technician_count',
        'main_problem',
        'uses_paper_notes',
        'has_stock_problem',
        'has_finance_report',
        'source',
        'status',
        'recommended_plan_id',
        'score',
        'last_contacted_at',
    ];

    protected $casts = [
        'monthly_service_orders' => 'integer',
        'technician_count' => 'integer',
        'uses_paper_notes' => 'boolean',
        'has_stock_problem' => 'boolean',
        'has_finance_report' => 'boolean',
        'score' => 'integer',
        'last_contacted_at' => 'datetime',
    ];

    public function diagnoses(): HasMany
    {
        return $this->hasMany(LeadDiagnosis::class, 'lead_id');
    }

    public function recommendedPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'recommended_plan_id');
    }

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }
}
