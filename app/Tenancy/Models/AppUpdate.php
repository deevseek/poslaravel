<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;

class AppUpdate extends Model
{
    protected $fillable = [
        'version',
        'title',
        'description',
        'released_at',
        'is_published',
    ];

    protected $casts = [
        'released_at' => 'date',
        'is_published' => 'boolean',
    ];

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }
}
