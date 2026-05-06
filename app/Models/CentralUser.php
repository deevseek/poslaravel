<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CentralUser extends Model
{
    protected $connection = 'mysql';

    protected $table = 'users';

    public function uploadedPricelists(): HasMany
    {
        return $this->hasMany(ContributorPricelist::class, 'uploaded_by_user_id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(CentralEmployee::class, 'user_id');
    }
}
