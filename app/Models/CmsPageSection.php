<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;

class CmsPageSection extends Model
{
    use HasTenantScope;

    protected $table = 'cms_page_sections';

    protected $fillable = ['tenant_id', 'page_slug', 'section_key', 'data'];

    protected $casts = ['data' => 'array'];

    // ── Static helpers ───────────────────────────────────────────────────────

    /**
     * Get all sections for a page as a flat keyed array:
     * ['welcome_message' => [...], 'teachers' => [...], ...]
     */
    public static function forPage(string $tenantId, string $pageSlug): array
    {
        return static::where('tenant_id', $tenantId)
            ->where('page_slug', $pageSlug)
            ->get()
            ->keyBy('section_key')
            ->map(fn($s) => $s->data ?? [])
            ->toArray();
    }

    /**
     * Get a single section's data array.
     */
    public static function getSection(string $tenantId, string $pageSlug, string $sectionKey): array
    {
        $record = static::where('tenant_id', $tenantId)
            ->where('page_slug', $pageSlug)
            ->where('section_key', $sectionKey)
            ->first();

        return $record ? ($record->data ?? []) : [];
    }

    /**
     * Upsert a section.
     */
    public static function saveSection(string $tenantId, string $pageSlug, string $sectionKey, array $data): void
    {
        static::updateOrCreate(
            ['tenant_id' => $tenantId, 'page_slug' => $pageSlug, 'section_key' => $sectionKey],
            ['data' => $data]
        );
    }

    // ── Page slug constants ──────────────────────────────────────────────────
    public const PAGES = [
        'home'          => 'Home',
        'teachers'      => 'Teachers',
        'events'        => 'Events',
        'about'         => 'About Us',
        'faq'           => 'FAQ',
        'admission'     => 'Online Admission',
        'gallery'       => 'Gallery',
        'news'          => 'News',
        'admit-card'    => 'Admit Card',
        'exam-results'  => 'Exam Results',
        'certificates'  => 'Certificates',
        'contact'       => 'Contact Us',
    ];

    // ── Section keys per page ────────────────────────────────────────────────
    public const PAGE_SECTIONS = [
        'home'         => ['welcome_message', 'teachers', 'testimonial', 'services', 'statistics', 'cta', 'options'],
        'teachers'     => ['options'],
        'events'       => ['events', 'options'],
        'about'        => ['about', 'service', 'cta', 'options'],
        'faq'          => ['faq', 'options'],
        'admission'    => ['admission', 'fields_setting', 'options'],
        'gallery'      => ['options'],
        'news'         => ['options'],
        'admit-card'   => ['options'],
        'exam-results' => ['options'],
        'certificates' => ['options'],
        'contact'      => ['contact', 'options'],
    ];
}
