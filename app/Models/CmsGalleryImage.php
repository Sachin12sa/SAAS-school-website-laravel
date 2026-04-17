<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsGalleryImage extends Model
{
    use HasTenantScope;

    protected $table = 'cms_gallery_images';

    protected $fillable = ['tenant_id', 'gallery_id', 'image_path', 'caption', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];

    public function gallery() { return $this->belongsTo(CmsGallery::class, 'gallery_id'); }
}
