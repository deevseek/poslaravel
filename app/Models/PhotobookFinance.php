<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhotobookFinance extends Model
{
    protected $fillable = [
        'photobook_order_id',
        'transaction_date',
        'type',
        'category',
        'amount',
        'reference_number',
        'note',
        'created_by',
    ];

    public function order()
    {
        return $this->belongsTo(PhotobookOrder::class, 'photobook_order_id');
    }
}
