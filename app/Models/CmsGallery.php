<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsGallery extends Model
{
    use HasTenantScope;

    protected $table = 'cms_galleries';

    protected $fillable = [
        'tenant_id', 'category_id', 'title', 'description',
        'thumb_image', 'show_on_website', 'sort_order',
    ];

    protected $casts = [
        'show_on_website' => 'boolean',
        'sort_order'      => 'integer',
    ];

    public function tenant()   { return $this->belongsTo(Tenant::class); }
    public function category() { return $this->belongsTo(CmsGalleryCategory::class, 'category_id'); }
    public function images()   { return $this->hasMany(CmsGalleryImage::class, 'gallery_id'); }
}
