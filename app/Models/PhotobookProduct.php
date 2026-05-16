<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class PhotobookProduct extends Model {use HasFactory; protected $fillable=['name','slug','category','size','default_pages','base_price','additional_page_price','cover_type','paper_type','production_estimate_days','description','image','is_active','sort_order']; public function orders(){return $this->hasMany(PhotobookOrder::class,'product_id');} public function designs(){return $this->belongsToMany(PhotobookContributorDesign::class,'photobook_product_designs','photobook_product_id','contributor_design_id')->withPivot(['is_active','sort_order'])->withTimestamps();} public function activeDesigns(){return $this->designs()->wherePivot('is_active',true);} }
