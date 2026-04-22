<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrintFinishing extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'extra_price', 'description'];
}
