<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ServicePhoto extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'photo_path',
        'original_name',
        'file_size',
    ];

    protected $appends = [
        'url',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function getUrlAttribute(): string
    {
        return Storage::url($this->photo_path);
    }
}
