<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'slug', 'title', 'content',
        'meta_title', 'meta_description', 'meta_image', 'is_visible',
    ];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function blocks()
    {
        return $this->hasMany(PageBlock::class)->orderBy('sort_order');
    }

    public function visibleBlocks()
    {
        return $this->hasMany(PageBlock::class)
                    ->where('is_visible', true)
                    ->orderBy('sort_order');
    }

    // Scopes
    public function scopeVisible($query) { return $query->where('is_visible', true); }
    public function scopeBySlug($query, string $slug) { return $query->where('slug', $slug); }
}