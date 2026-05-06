<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PageBlock extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'page_id',
        'tenant_id',
        'type',
        'title',
        'subtitle',
        'content',
        'image_path',
        'button_text',
        'button_url',
        'extra',
        'settings',
        'order',
        'sort_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'extra'      => 'array',
            'settings'   => 'array',
            'is_visible' => 'boolean',
            'order'      => 'integer',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (self $block) => $block->clearHomepageCache());
        static::deleted(fn (self $block) => $block->clearHomepageCache());
    }

    public function page() { return $this->belongsTo(Page::class); }
    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function scopeHomepage(Builder $query): Builder
    {
        return $query->whereNull('page_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('sort_order')->orderBy('id');
    }

    public static function homepageBlocks(bool $visibleOnly = true)
    {
        $tenantId = tenant('id');
        $cacheKey = "homepage_blocks:{$tenantId}:".($visibleOnly ? 'visible' : 'all');

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($visibleOnly) {
            $query = static::homepage()->ordered();

            if ($visibleOnly) {
                $query->visible();
            }

            return $query->get();
        });
    }

    public function getDisplayOrderAttribute(): int
    {
        return (int) ($this->order ?? $this->sort_order ?? 0);
    }

    public function getMergedExtraAttribute(): array
    {
        return array_replace_recursive($this->settings ?? [], $this->extra ?? []);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return Storage::url($this->image_path);
    }

    private function clearHomepageCache(): void
    {
        $tenantId = $this->tenant_id ?: tenant('id');
        if (! $tenantId) {
            return;
        }

        Cache::forget("homepage_blocks:{$tenantId}:visible");
        Cache::forget("homepage_blocks:{$tenantId}:all");
    }
}
