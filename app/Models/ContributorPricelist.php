<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContributorPricelist extends Model
{
    use HasFactory;

    protected $fillable = [
        'importer_name',
        'product_name',
        'sku',
        'unit',
        'price',
        'notes',
    ];
}
