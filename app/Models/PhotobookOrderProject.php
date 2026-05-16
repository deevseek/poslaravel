<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PhotobookOrderProject extends Model{protected $fillable=['photobook_order_id','design_id','project_json','preview_pdf','final_pdf'];protected $casts=['project_json'=>'array'];}
