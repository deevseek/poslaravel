<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
class PhotobookContributorDesign extends Model {
    use HasFactory;
    protected $fillable=['contributor_id','title','category','theme','size','total_pages','cover_type','paper_type','description','thumbnail','preview_file','source_file','price','commission_type','commission_value','status','rejection_reason','is_featured','is_active','approved_by','approved_at'];
    protected $casts=['is_featured'=>'boolean','is_active'=>'boolean','approved_at'=>'datetime'];
    protected $appends=['thumbnail_url'];
    public function contributor(){return $this->belongsTo(PhotobookContributor::class,'contributor_id');}
    public function files(){return $this->hasMany(PhotobookContributorDesignFile::class,'design_id');}
    public function earnings(){return $this->hasMany(PhotobookContributorEarning::class,'design_id');}

    public function getThumbnailUrlAttribute(): ?string
    {
        if (empty($this->thumbnail)) {
            return null;
        }

        if (!Storage::disk('public')->exists($this->thumbnail)) {
            return null;
        }

        return Storage::url($this->thumbnail);
    }
}
