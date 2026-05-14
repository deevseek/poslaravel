<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class PhotobookStatusHistory extends Model {protected $fillable=['photobook_order_id','old_status','new_status','note','changed_by']; public function order(){return $this->belongsTo(PhotobookOrder::class,'photobook_order_id');}}
