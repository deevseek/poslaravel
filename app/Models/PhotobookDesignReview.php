<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class PhotobookDesignReview extends Model {protected $fillable=['photobook_order_id','preview_file','revision_file','status','admin_note','customer_note','approved_at']; protected $casts=['approved_at'=>'datetime']; public function order(){return $this->belongsTo(PhotobookOrder::class,'photobook_order_id');}}
