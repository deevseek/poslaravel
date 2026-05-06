<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CentralEmployee extends Model
{
    protected $connection = 'mysql';

    protected $table = 'employees';
}
