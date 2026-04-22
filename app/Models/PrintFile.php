<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintFile extends Model
{
    use HasFactory;

    protected $fillable = ['print_order_id', 'file_name', 'file_path', 'version', 'status', 'notes'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PrintOrder::class, 'print_order_id');
    }
}
