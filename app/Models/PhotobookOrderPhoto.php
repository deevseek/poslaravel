<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PhotobookOrderPhoto extends Model{protected $fillable=['photobook_order_id','original_file','processed_file','file_name','file_size','mime_type'];}
