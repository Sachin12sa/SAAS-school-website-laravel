<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tag extends Model
{
    use HasTenantScope;

    protected $fillable = ['tenant_id', 'name', 'slug', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    // ── Relationships ──────────────────────────────────────────────────────────
    public function tenant()    { return $this->belongsTo(Tenant::class); }
    public function newsPosts() { return $this->belongsToMany(NewsPost::class, 'news_post_tag'); }

    // ── Auto-slug on create ────────────────────────────────────────────────────
    protected static function booted(): void
    {
        static::creating(function (self $tag) {
            if (empty($tag->slug)) {
                $tag->slug = Str::slug($tag->name);
            }
        });
    }

    // ── Scopes ─────────────────────────────────────────────────────────────────
    public function scopeOrdered($q) { return $q->orderBy('sort_order')->orderBy('name'); }
}
