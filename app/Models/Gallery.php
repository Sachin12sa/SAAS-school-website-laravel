<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name', 'description', 'cover_image', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function images()
    {
        return $this->hasMany(GalleryImage::class)->orderBy('sort_order');
    }
}