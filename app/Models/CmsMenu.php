<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsMenu extends Model
{
    use HasTenantScope;

    protected $table = 'cms_menus';

    protected $fillable = [
        'tenant_id',
        'menu_type',
        'title',
        'position',
        'publish',
        'target_new_window',
        'is_external',
        'external_link',
        'route_name',
        'parent_id',
    ];

    protected $casts = [
        'publish'            => 'boolean',
        'target_new_window'  => 'boolean',
        'is_external'        => 'boolean',
    ];

    // ── Relationships ────────────────────────────────────────────────────────
    public function parent(): BelongsTo
    {
        return $this->belongsTo(CmsMenu::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(CmsMenu::class, 'parent_id')->orderBy('position');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────
    public function scopeForTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopePublished($query)
    {
        return $query->where('publish', true);
    }

    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────
    public static function seedDefaults(string $tenantId): void
    {
        $defaults = [
            ['title' => 'Home',             'position' => 1,  'route_name' => 'home'],
            ['title' => 'Teachers',         'position' => 2,  'route_name' => 'teachers'],
            ['title' => 'Events',           'position' => 3,  'route_name' => 'events'],
            ['title' => 'About Us',         'position' => 4,  'route_name' => 'about'],
            ['title' => 'FAQ',              'position' => 5,  'route_name' => 'faq'],
            ['title' => 'Online Admission', 'position' => 6,  'route_name' => 'admission'],
            ['title' => 'Gallery',          'position' => 7,  'route_name' => 'gallery'],
            ['title' => 'News',             'position' => 8,  'route_name' => 'news'],
            ['title' => 'Contact Us',       'position' => 13, 'route_name' => 'contact'],
        ];

        foreach ($defaults as $item) {
            static::firstOrCreate(
                ['tenant_id' => $tenantId, 'route_name' => $item['route_name']],
                array_merge($item, ['tenant_id' => $tenantId, 'menu_type' => 'system'])
            );
        }

        // Pages sub-menus
        $pages = static::firstOrCreate(
            ['tenant_id' => $tenantId, 'route_name' => 'pages'],
            ['tenant_id' => $tenantId, 'menu_type' => 'system', 'title' => 'Pages', 'position' => 9, 'route_name' => 'pages']
        );

        foreach (['Admit Card' => 'admit-card', 'Exam Results' => 'exam-results', 'Certificates' => 'certificates'] as $title => $route) {
            static::firstOrCreate(
                ['tenant_id' => $tenantId, 'route_name' => $route],
                ['tenant_id' => $tenantId, 'menu_type' => 'system', 'title' => $title, 'position' => 0, 'route_name' => $route, 'parent_id' => $pages->id]
            );
        }
    }
}
