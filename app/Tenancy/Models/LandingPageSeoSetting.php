<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPageSeoSetting extends Model
{
    protected $fillable = [
        'meta_title',
        'meta_description',
        'keywords',
        'canonical_url',
        'og_image',
        'hero_badge',
        'hero_cta',
        'structured_data',
        'optimization_notes',
        'last_optimized_at',
        'is_active',
    ];

    protected $casts = [
        'keywords' => 'array',
        'structured_data' => 'array',
        'optimization_notes' => 'array',
        'last_optimized_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }
}
