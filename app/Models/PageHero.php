<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PageHero extends Model
{
    use HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'page_slug',
        'page_label',
        'badge_text',
        'heading',
        'subheading',
        'primary_button_text',
        'primary_button_url',
        'secondary_button_text',
        'secondary_button_url',
        'bg_image_path',
        'bg_image_opacity',
        'bg_overlay_style',
        'badge_style',
        'template_style',
        'animation_style',
        'min_height',
        'text_align',
        'show_rings',
        'stats',
        'meta_title',
        'meta_description',
        'is_active',
    ];

    protected $casts = [
        'stats'            => 'array',
        'show_rings'       => 'boolean',
        'is_active'        => 'boolean',
        'bg_image_opacity' => 'float',
    ];

    // ── Default page definitions ───────────────────────────────────────────
    public static function defaultPages(): array
    {
        return [
            ['page_slug' => 'home',       'page_label' => 'Home Hero',       'heading' => 'Welcome to Our School'],
            ['page_slug' => 'about',      'page_label' => 'About Us Hero',   'heading' => 'About Us'],
            ['page_slug' => 'programs',   'page_label' => 'Programs Hero',   'heading' => 'Academic Programs'],
            ['page_slug' => 'life-at-ssss','page_label' => 'Life at School Hero', 'heading' => 'Life at School'],
            ['page_slug' => 'boarding',   'page_label' => 'Boarding Hero',   'heading' => 'Boarding Life'],
            ['page_slug' => 'transportation', 'page_label' => 'Transportation Hero', 'heading' => 'Transportation'],
            ['page_slug' => 'contact',    'page_label' => 'Contact Hero',    'heading' => 'Contact Us'],
            ['page_slug' => 'admissions', 'page_label' => 'Admissions Hero', 'heading' => 'Apply for Admission'],
            ['page_slug' => 'news',       'page_label' => 'News Hero',       'heading' => 'Latest News'],
            ['page_slug' => 'events',     'page_label' => 'Events Hero',     'heading' => 'Events'],
            ['page_slug' => 'teachers',   'page_label' => 'Teachers Hero',   'heading' => 'Meet Our Teachers'],
            ['page_slug' => 'testimonials','page_label' => 'Testimonials Hero', 'heading' => 'Testimonials'],
            ['page_slug' => 'gallery',    'page_label' => 'Gallery Hero',    'heading' => 'Photo Gallery'],
            ['page_slug' => 'faq',        'page_label' => 'FAQ Hero',        'heading' => 'Frequently Asked Questions'],
            ['page_slug' => 'admit-card', 'page_label' => 'Admit Card Hero', 'heading' => 'Admit Card'],
            ['page_slug' => 'exam-results', 'page_label' => 'Exam Results Hero', 'heading' => 'Exam Results'],
            ['page_slug' => 'certificates', 'page_label' => 'Certificates Hero', 'heading' => 'Certificates'],
        ];
    }

    // ── Ensure all default heroes exist for current tenant ─────────────────
    public static function ensureDefaults(): void
    {
        $tid = tenant('id');
        foreach (static::defaultPages() as $page) {
            static::firstOrCreate(
                ['tenant_id' => $tid, 'page_slug' => $page['page_slug']],
                array_merge($page, ['tenant_id' => $tid])
            );
        }
    }

    // ── Cache key ──────────────────────────────────────────────────────────
    public static function cacheKey(string $slug): string
    {
        return 'page_hero:' . tenant('id') . ':' . $slug;
    }

    // ── Fetch with cache ───────────────────────────────────────────────────
    public static function forPage(string $slug): ?self
    {
        return static::where('page_slug', $slug)->where('is_active', true)->first();
    }

    // ── Clear cache on save/delete ─────────────────────────────────────────
    protected static function booted(): void
    {
        $clear = fn (self $m) => Cache::forget(static::cacheKey($m->page_slug));
        static::saved($clear);
        static::deleted($clear);
    }

    // ── Background image public URL ────────────────────────────────────────
    public function bgImageUrl(): ?string
    {
        if (! $this->bg_image_path) {
            return null;
        }
        return Storage::disk('public')->url($this->bg_image_path);
    }

    // ── Safe opacity (guard against legacy values > 1) ─────────────────────
    public function getSafeOpacityAttribute(): float
    {
        $v = (float) $this->bg_image_opacity;
        if ($v > 1) {
            $v = $v / 100;
        }
        return max(0.0, min(1.0, $v));
    }

    // ── Overlay gradient CSS ───────────────────────────────────────────────
    public function overlayGradient(): string
    {
        return match ($this->bg_overlay_style) {
            'light' => 'linear-gradient(135deg,rgba(255,255,255,0.65) 0%,rgba(255,255,255,0.4) 55%,rgba(200,146,42,0.05) 100%)',
            'gold'  => 'linear-gradient(135deg,rgba(200,146,42,0.92) 0%,rgba(183,140,10,0.75) 55%,rgba(13,27,46,0.5) 100%)',
            default => 'linear-gradient(135deg,rgba(6,14,28,0.96) 0%,rgba(13,27,46,0.85) 55%,rgba(200,146,42,0.07) 100%)',
        };
    }

    // ── Badge inline style ─────────────────────────────────────────────────
    public function badgeInlineStyle(): string
    {
        return $this->badge_style === 'gold'
            ? 'background:rgba(200,146,42,0.12);border:1px solid rgba(200,146,42,0.28);color:#c8922a'
            : 'background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.14);color:rgba(255,255,255,0.88)';
    }
}
