<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadDiagnosis extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'input_payload',
        'score',
        'lead_temperature',
        'pain_points',
        'recommended_features',
        'recommended_plan_id',
        'ai_summary',
        'reason',
        'cta_text',
        'whatsapp_followup',
        'provider',
        'model',
        'prompt_version',
        'output_payload',
    ];

    protected $casts = [
        'input_payload' => 'array',
        'score' => 'integer',
        'pain_points' => 'array',
        'recommended_features' => 'array',
        'output_payload' => 'array',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(ProfessionalServiceLead::class, 'lead_id');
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
