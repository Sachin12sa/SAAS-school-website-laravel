<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsGalleryCategory extends Model
{
    use HasTenantScope;

    protected $table = 'cms_gallery_categories';

    protected $fillable = ['tenant_id', 'name', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];

    public function tenant()    { return $this->belongsTo(Tenant::class); }
    public function galleries() { return $this->hasMany(CmsGallery::class, 'category_id'); }
}
