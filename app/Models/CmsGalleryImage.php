<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsGalleryImage extends Model
{
    use HasTenantScope;

    protected $table = 'cms_gallery_images';

    protected $fillable = [
        'tenant_id', 'gallery_id', 'media_type', 'image_path', 'video_url',
        'caption', 'is_visible', 'sort_order',
    ];

    protected $casts = ['is_visible' => 'boolean', 'sort_order' => 'integer'];

    public function gallery() { return $this->belongsTo(CmsGallery::class, 'gallery_id'); }

    /** Absolute URL for an image item. */
    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return \Illuminate\Support\Str::startsWith($this->image_path, ['http://', 'https://'])
            ? $this->image_path
            : url('storage/' . ltrim($this->image_path, '/'));
    }
}
