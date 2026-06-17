<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JntAreaMapping extends Model
{
    use HasFactory;
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function getConnectionName()
    {
        return config('tenancy.central_connection', config('database.default'));
    }
}
