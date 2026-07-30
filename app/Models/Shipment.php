<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PENDING_BILLING = 'pending_billing';
    public const STATUS_BILLING_CREATED = 'billing_created';
    public const STATUS_BILLING_FAILED = 'billing_failed';
    public const STATUS_WAITING_PICKUP = 'waiting_pickup';
    public const STATUS_AWAITING_DROPOFF = 'awaiting_dropoff';
    public const STATUS_PICKED_UP = 'picked_up';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_PROBLEM = 'problem';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_CANCELLED = 'cancelled';

    protected $guarded = [];

    protected $casts = [
        'shipping_cost' => 'decimal:2', 'weight_kg' => 'decimal:2', 'goods_value' => 'decimal:2',
        'insurance' => 'decimal:2', 'cod' => 'decimal:2', 'request_payload' => 'array',
        'response_payload' => 'array', 'tracking_payload' => 'array', 'tracking_history' => 'array',
        'send_start_time' => 'datetime', 'send_end_time' => 'datetime', 'billing_requested_at' => 'datetime',
        'billed_at' => 'datetime', 'last_tracked_at' => 'datetime', 'delivered_at' => 'datetime', 'cancelled_at' => 'datetime',
        'wallet_reserved_at' => 'datetime', 'wallet_captured_at' => 'datetime', 'wallet_released_at' => 'datetime',
    ];

    public function transaction() { return $this->belongsTo(Transaction::class); }
}
