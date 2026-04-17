<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class NewsPost extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id', 'author_id', 'title', 'slug', 'excerpt', 'body',
        'featured_image', 'is_featured', 'status', 'published_at',
        'show_on_website', 'news_date',
        'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'is_featured'  => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    // Relationships
    public function tenant()  { return $this->belongsTo(Tenant::class); }
    public function author()  { return $this->belongsTo(User::class, 'author_id'); }
    public function tags()    { return $this->belongsToMany(Tag::class, 'news_post_tag'); }

    // Scopes
    public function scopePublished($q) {
        return $q->where('status', 'published')
                 ->where('published_at', '<=', now());
    }
    public function scopeFeatured($q) { return $q->where('is_featured', true); }
    public function scopeLatest($q)   { return $q->orderBy('published_at', 'desc'); }
}