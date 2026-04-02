<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    use HasTenantScope;

    protected $fillable = ['gallery_id', 'tenant_id', 'caption', 'image_path', 'sort_order'];

    public function gallery() { return $this->belongsTo(Gallery::class); }
}