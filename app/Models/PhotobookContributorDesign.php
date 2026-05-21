<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
class PhotobookContributorDesign extends Model {
    use HasFactory;
    protected $fillable=['contributor_id','title','category','theme','size','total_pages','schema_pages_count','preview_pages_count','pages_count_source','page_size','cover_type','paper_type','description','thumbnail','idml_file','design_schema','design_schema_generated_at','design_schema_version','design_schema_source','design_schema_parser_meta','schema_status','schema_build_progress','schema_build_step','schema_build_started_at','schema_build_finished_at','schema_error','schema_generated_at','preview_file','source_file','price','commission_type','commission_value','status','rejection_reason','is_featured','is_active','approved_by','approved_at','design_package_zip','package_extract_path','package_idml_file','package_pdf_file','package_indd_file','package_links_path','package_fonts_path','package_status','package_error','package_files','package_extracted_at','page_previews','preview_status','preview_error','preview_generated_at'];
    protected $casts=['total_pages'=>'integer','preview_pages_count'=>'integer','schema_pages_count'=>'integer','is_featured'=>'boolean','is_active'=>'boolean','approved_at'=>'datetime','design_schema_generated_at'=>'datetime','design_schema'=>'array','design_schema_parser_meta'=>'array','schema_build_progress'=>'integer','schema_build_started_at'=>'datetime','schema_build_finished_at'=>'datetime','schema_generated_at'=>'datetime','package_files'=>'array','package_extracted_at'=>'datetime','page_previews'=>'array','preview_generated_at'=>'datetime'];
    protected $appends=['thumbnail_url','idml_file_url'];
    public function contributor(){return $this->belongsTo(PhotobookContributor::class,'contributor_id');}
    public function files(){return $this->hasMany(PhotobookContributorDesignFile::class,'design_id');}
    public function earnings(){return $this->hasMany(PhotobookContributorEarning::class,'design_id');}
    public function orders(){return $this->hasMany(PhotobookOrder::class,'contributor_design_id');}
    public function products(){return $this->belongsToMany(PhotobookProduct::class,'photobook_product_designs','contributor_design_id','photobook_product_id')->withPivot(['is_active','sort_order'])->withTimestamps();}
    public function activeProducts(){return $this->products()->wherePivot('is_active',true);}
    public function scopeApproved($q){return $q->where($this->getTable().'.status','approved');}
    public function scopeActive($q){return $q->where($this->getTable().'.is_active',true);}
    public function scopeAvailableForCustomer($q){return $q->approved()->active()->where('schema_status', 'ready')->whereIn('design_schema_source', ['idml_package','idml'])->whereNotNull('design_schema')->whereNotNull('total_pages')->whereNotNull('thumbnail');}


    public function getThumbnailUrlAttribute(): ?string
    {
        $thumbnailPath = $this->normalizePublicPath($this->thumbnail);

        if (empty($thumbnailPath)) {
            return null;
        }

        if (!Storage::disk('public')->exists($thumbnailPath)) {
            return null;
        }

        return Storage::url($thumbnailPath);
    }
    public function getIdmlFileUrlAttribute(): ?string
    {
        $idmlPath = $this->normalizePublicPath($this->idml_file);
        if (empty($idmlPath) || !Storage::disk('public')->exists($idmlPath)) {
            return null;
        }
        return Storage::url($idmlPath);
    }

    private function normalizePublicPath(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        $normalized = trim($path);
        $normalized = preg_replace('#^https?://[^/]+/#', '', $normalized);
        $normalized = preg_replace('#^/?public/storage/#', '', $normalized);
        $normalized = preg_replace('#^/?storage/app/public/#', '', $normalized);
        $normalized = preg_replace('#^/?storage/#', '', $normalized);
        $normalized = ltrim((string) $normalized, '/');

        return $normalized !== '' ? $normalized : null;
    }
}
