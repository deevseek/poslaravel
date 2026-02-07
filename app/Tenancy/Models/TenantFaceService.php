<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TenantFaceService extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'api_key',
        'port',
        'base_path',
        'service_name',
        'status',
    ];

    public function getConnectionName()
    {
        return config('tenancy.central_connection', 'mysql');
    }
}
