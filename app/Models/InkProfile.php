<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InkProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'printer_type',
        'ink_type',
        'ink_ml_per_m2',
        'cost_per_ml',
    ];

    protected $casts = [
        'ink_ml_per_m2' => 'decimal:4',
        'cost_per_ml' => 'decimal:2',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(PrintOrder::class, 'ink_profile_id');
    }
}
