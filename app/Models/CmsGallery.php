<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsGallery extends Model
{
    use HasTenantScope;

    protected $table = 'cms_galleries';

    protected $fillable = [
        'tenant_id', 'category_id', 'program_id', 'title', 'description',
        'thumb_image', 'show_on_website', 'main_gallery', 'sort_order',
    ];

    protected $casts = [
        'show_on_website' => 'boolean',
        'main_gallery'    => 'boolean',
        'sort_order'      => 'integer',
    ];

    public function tenant()   { return $this->belongsTo(Tenant::class); }
    public function category() { return $this->belongsTo(CmsGalleryCategory::class, 'category_id'); }
    public function program()  { return $this->belongsTo(CmsProgram::class, 'program_id'); }
    public function images()   { return $this->hasMany(CmsGalleryImage::class, 'gallery_id'); }

    /** Visible photos only. */
    public function photos()
    {
        return $this->hasMany(CmsGalleryImage::class, 'gallery_id')
            ->where('media_type', 'image')->where('is_visible', true)->orderBy('sort_order');
    }

    /** Visible videos only. */
    public function videos()
    {
        return $this->hasMany(CmsGalleryImage::class, 'gallery_id')
            ->where('media_type', 'video')->where('is_visible', true)->orderBy('sort_order');
    }
}
