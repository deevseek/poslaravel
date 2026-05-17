<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MidtransWebhookLog extends Model
{
    protected $fillable = [
        'order_id',
        'provider',
        'module',
        'transaction_status',
        'payload',
        'signature_valid',
        'status',
        'message',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'signature_valid' => 'boolean',
        'processed_at' => 'datetime',
    ];
}
