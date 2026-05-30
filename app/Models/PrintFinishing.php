<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrintFinishing extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'extra_price', 'description'];

    protected $casts = [
        'extra_price' => 'decimal:2',
    ];

    public function setExtraPriceAttribute(mixed $value): void
    {
        $this->attributes['extra_price'] = $value === null || $value === '' ? 0 : $value;
    }
}
