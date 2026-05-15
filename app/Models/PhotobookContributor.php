<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class PhotobookContributor extends Authenticatable
{
    use HasFactory;

    public const ROLE_ADMIN_DESAINER = 'admin_desainer';
    public const ROLE_CONTRIBUTOR = 'contributor';

    protected $fillable = ['name','email','phone','password','role','avatar','address','bio','portfolio_url','bank_name','bank_account_number','bank_account_name','status','created_by','updated_by','last_login_at'];
    protected $hidden = ['password'];
    protected $casts = ['last_login_at' => 'datetime'];

    public function designs(){ return $this->hasMany(PhotobookContributorDesign::class,'contributor_id'); }
    public function earnings(){ return $this->hasMany(PhotobookContributorEarning::class,'contributor_id'); }

    public function isAdminDesainer(): bool { return $this->role === self::ROLE_ADMIN_DESAINER; }
    public function isContributor(): bool { return $this->role === self::ROLE_CONTRIBUTOR; }
    public function canManageContributors(): bool { return $this->isAdminDesainer(); }
    public function canManageAllDesigns(): bool { return $this->isAdminDesainer(); }
    public function canManageOwnDesigns(): bool { return $this->isContributor(); }
}
