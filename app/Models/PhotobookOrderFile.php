<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class PhotobookOrderFile extends Model {protected $fillable=['photobook_order_id','file_name','file_path','file_type','file_size','uploaded_by']; public function order(){return $this->belongsTo(PhotobookOrder::class,'photobook_order_id');}}
