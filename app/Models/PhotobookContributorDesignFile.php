<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PhotobookContributorDesignFile extends Model {
    protected $fillable=['design_id','file_name','file_path','file_type','file_size','file_category'];
    public function design(){return $this->belongsTo(PhotobookContributorDesign::class,'design_id');}
}
