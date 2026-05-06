<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContributorPricelist extends Model
{
    use HasFactory;

    protected $connection = 'mysql';

    protected $fillable = [
        'importer_name',
        'product_name',
        'sku',
        'unit',
        'price',
        'notes',
        'uploaded_by_user_id',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(CentralUser::class, 'uploaded_by_user_id');
    }
}
