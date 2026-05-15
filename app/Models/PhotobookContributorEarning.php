<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PhotobookContributorEarning extends Model {
    protected $fillable=['contributor_id','design_id','photobook_order_id','order_number','amount','status','note','paid_at'];
    protected $casts=['paid_at'=>'datetime'];
    public function contributor(){return $this->belongsTo(PhotobookContributor::class,'contributor_id');}
    public function design(){return $this->belongsTo(PhotobookContributorDesign::class,'design_id');}
    public function order(){return $this->belongsTo(PhotobookOrder::class,'photobook_order_id');}
}
