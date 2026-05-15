<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class PhotobookContributor extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['name','email','phone','password','avatar','address','bio','portfolio_url','bank_name','bank_account_number','bank_account_name','status','last_login_at'];
    protected $hidden = ['password'];
    protected $casts = ['last_login_at' => 'datetime'];

    public function designs(){ return $this->hasMany(PhotobookContributorDesign::class,'contributor_id'); }
    public function earnings(){ return $this->hasMany(PhotobookContributorEarning::class,'contributor_id'); }
}
