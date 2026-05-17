<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PhotobookMidtransTestLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'action',
        'endpoint',
        'method',
        'request_payload',
        'response_payload',
        'status_code',
        'success',
        'message',
        'order_number',
        'duration_ms',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'success' => 'boolean',
    ];
}
