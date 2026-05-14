<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class PhotobookProduct extends Model {use HasFactory; protected $fillable=['name','category','size','default_pages','base_price','additional_page_price','cover_type','paper_type','production_estimate_days','description','image','is_active']; public function orders(){return $this->hasMany(PhotobookOrder::class,'product_id');}}
