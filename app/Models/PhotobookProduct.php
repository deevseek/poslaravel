<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PhotobookProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'category',
        'size',
        'default_pages',
        'base_price',
        'additional_page_price',
        'cover_type',
        'paper_type',
        'production_estimate_days',
        'description',
        'image',
        'is_active',
        'sort_order',
    ];

    protected $appends = ['thumbnail_url'];

    public function orders()
    {
        return $this->hasMany(PhotobookOrder::class, 'product_id');
    }

    public function designs()
    {
        return $this->belongsToMany(
            PhotobookContributorDesign::class,
            'photobook_product_designs',
            'photobook_product_id',
            'contributor_design_id'
        )->withPivot(['is_active', 'sort_order'])->withTimestamps();
    }

    public function activeDesigns()
    {
        return $this->designs()
            ->wherePivot('is_active', true)
            ->where(function ($query) {
                $query->where('photobook_contributor_designs.is_active', true)
                    ->orWhere('photobook_contributor_designs.status', 'active')
                    ->orWhere('photobook_contributor_designs.status', 'approved');
            })
            ->whereNotNull('photobook_contributor_designs.thumbnail')
            ->whereNotNull('photobook_contributor_designs.idml_file')
            ->orderBy('photobook_product_designs.sort_order');
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        $productImage = $this->normalizePublicPath($this->image);

        if (!empty($productImage) && Storage::disk('public')->exists($productImage)) {
            return Storage::url($productImage);
        }

        $design = $this->relationLoaded('activeDesigns')
            ? $this->activeDesigns->first()
            : $this->activeDesigns()->first();

        if (!$design) {
            return null;
        }

        $designThumbnail = $this->normalizePublicPath($design->thumbnail);

        if (empty($designThumbnail) || !Storage::disk('public')->exists($designThumbnail)) {
            return null;
        }

        return Storage::url($designThumbnail);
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
