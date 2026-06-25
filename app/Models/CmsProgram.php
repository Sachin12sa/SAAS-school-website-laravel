<?php

namespace App\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A website Academics program (Primary Level, +2 Science, …).
 * Prefixed `Cms` + table `cms_programs` to avoid clashing with the unrelated
 * Higher-Ed App\Models\HigherEd\Program (table `programs`).
 */
class CmsProgram extends Model
{
    use HasTenantScope;

    protected $table = 'cms_programs';

    protected $fillable = [
        'tenant_id', 'name', 'slug', 'level_group', 'badge', 'summary',
        'welcome_intro', 'cover_image', 'accent_color', 'content',
        'sort_order', 'is_published', 'show_on_home',
    ];

    protected $casts = [
        'content'      => 'array',
        'is_published' => 'boolean',
        'show_on_home' => 'boolean',
        'sort_order'   => 'integer',
    ];

    /** The five program sub-pages (tab key => label). */
    public const TABS = [
        'welcome'       => 'Welcome',
        'academics'     => 'Academics',
        'co-curricular' => 'Co-Curricular',
        'gallery'       => 'Gallery',
        'video'         => 'Video Gallery',
    ];

    // ── Relations ───────────────────────────────────────────────────────────
    public function galleries()
    {
        return $this->hasMany(CmsGallery::class, 'program_id');
    }

    public function partners()
    {
        return $this->belongsToMany(CmsPartner::class, 'cms_program_partner', 'program_id', 'partner_id')
            ->withPivot('sort_order')
            ->orderBy('cms_program_partner.sort_order');
    }

    // ── Scopes ──────────────────────────────────────────────────────────────
    public function scopePublished($q)
    {
        return $q->where('is_published', true);
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    // ── Helpers ─────────────────────────────────────────────────────────────
    public function coverUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        return Str::startsWith($this->cover_image, ['http://', 'https://'])
            ? $this->cover_image
            : url('storage/' . ltrim($this->cover_image, '/'));
    }

    public function previous(): ?self
    {
        return static::ordered()->where('sort_order', '<=', $this->sort_order)
            ->where('id', '!=', $this->id)->orderByDesc('sort_order')->orderByDesc('id')->first()
            ?? static::ordered()->where('id', '!=', $this->id)->orderByDesc('sort_order')->first();
    }

    public function next(): ?self
    {
        return static::ordered()->where('sort_order', '>=', $this->sort_order)
            ->where('id', '!=', $this->id)->orderBy('sort_order')->orderBy('id')->first()
            ?? static::ordered()->where('id', '!=', $this->id)->first();
    }

    /**
     * Seed the five default SSSS programs for a tenant. Idempotent (by slug),
     * never overwrites edits. Returns the number created.
     */
    public static function seedDefaults(?string $tenantId = null): int
    {
        $tenantId ??= (tenancy()->initialized ? tenant('id') : null);
        if (! $tenantId) {
            return 0;
        }

        $created = 0;
        foreach (self::DEFAULTS as $i => $data) {
            if (static::where('tenant_id', $tenantId)->where('slug', $data['slug'])->exists()) {
                continue;
            }
            // Seed editable cards so the demo content is real (not a view fallback).
            $data['content']['co_curricular_activities'] = self::CO_CURRICULAR;
            $data['content']['sports'] = self::SPORTS;
            $data['content']['music'] = self::MUSIC;
            static::create(array_merge($data, ['tenant_id' => $tenantId, 'sort_order' => $i + 1]));
            $created++;
        }

        return $created;
    }

    private const SCHOOL_SUBJECTS = [
        'English', 'Mathematics', 'Science', 'Nepali', 'Social Studies',
        'Computer / ICT', 'Moral Education', 'Art & Design', 'Music', 'Sports',
    ];

    private const FEATURE_CARDS = ['Caring Guidance', 'Strong Foundation', 'Practical Learning', 'Confidence Building', 'Future Readiness'];

    /** Editable co-curricular cards (title + description; the school adds an image per card). */
    private const CO_CURRICULAR = [
        ['title' => 'Sports', 'description' => 'Football, basketball, athletics, and indoor games.', 'image' => null],
        ['title' => 'Music & Dance', 'description' => 'Vocal, instrumental, and cultural performances.', 'image' => null],
        ['title' => 'Arts & Creativity', 'description' => 'Drawing, craft, and creative expression.', 'image' => null],
        ['title' => 'Clubs & Houses', 'description' => 'Debate, science, eco, and house activities.', 'image' => null],
        ['title' => 'Leadership', 'description' => 'Student council, prefects, and responsibility.', 'image' => null],
        ['title' => 'Community Service', 'description' => 'Social work and giving back to the community.', 'image' => null],
    ];

    private const SPORTS = [
        ['title' => 'Football', 'description' => '', 'image' => null],
        ['title' => 'Basketball', 'description' => '', 'image' => null],
        ['title' => 'Athletics', 'description' => '', 'image' => null],
        ['title' => 'Table Tennis', 'description' => '', 'image' => null],
        ['title' => 'Indoor Games', 'description' => '', 'image' => null],
    ];

    private const MUSIC = [
        ['title' => 'Vocal Music', 'description' => '', 'image' => null],
        ['title' => 'Instrumental Practice', 'description' => '', 'image' => null],
        ['title' => 'School Performances', 'description' => '', 'image' => null],
        ['title' => 'Cultural Programs', 'description' => '', 'image' => null],
    ];

    private const DEFAULTS = [
        [
            'name' => 'Primary Level', 'slug' => 'primary-level', 'level_group' => 'school', 'badge' => 'Grades 1-5',
            'summary' => 'A foundation stage focused on basic skills, creativity, confidence, discipline, values, and joyful learning.',
            'welcome_intro' => 'Our Primary Level focuses on foundation skills, confidence, creativity, values, discipline, and joyful learning.',
            'content' => ['subjects' => self::SCHOOL_SUBJECTS, 'feature_cards' => self::FEATURE_CARDS],
        ],
        [
            'name' => 'Middle School', 'slug' => 'middle-school', 'level_group' => 'school', 'badge' => 'Grades 6-8',
            'summary' => 'A bridging stage focused on deeper subject learning, independent study, teamwork, communication, and responsibility.',
            'welcome_intro' => 'Our Middle School focuses on independent learning, teamwork, communication, subject depth, discipline, and responsibility.',
            'content' => ['subjects' => self::SCHOOL_SUBJECTS, 'feature_cards' => self::FEATURE_CARDS],
        ],
        [
            'name' => 'Secondary Level', 'slug' => 'secondary-level', 'level_group' => 'school', 'badge' => 'Grades 9-10',
            'summary' => 'A preparation stage focused on subject depth, SEE readiness, leadership, discipline, and future academic choices.',
            'welcome_intro' => 'Our Secondary Level focuses on SEE preparation, subject mastery, career awareness, leadership, and study discipline.',
            'content' => ['subjects' => self::SCHOOL_SUBJECTS, 'feature_cards' => self::FEATURE_CARDS],
        ],
        [
            'name' => '+2 Science', 'slug' => 'plus-2-science', 'level_group' => 'college', 'badge' => 'Grades 11-12',
            'summary' => 'An advanced academic pathway for students aiming for medicine, engineering, science, technology, research, and professional studies.',
            'welcome_intro' => 'Our +2 Science focuses on science foundation, lab work, entrance preparation, research thinking, and professional pathways.',
            'content' => ['subjects' => ['Physics', 'Chemistry', 'Biology', 'Mathematics', 'English', 'Nepali', 'Computer Science', 'Laboratory Work', 'Entrance Preparation'], 'feature_cards' => ['Strong Foundation', 'Practical Learning', 'Future Readiness']],
        ],
        [
            'name' => '+2 Management', 'slug' => 'plus-2-management', 'level_group' => 'college', 'badge' => 'Grades 11-12',
            'summary' => 'An advanced academic pathway for students interested in business, accounting, finance, entrepreneurship, management, and leadership.',
            'welcome_intro' => 'Our +2 Management focuses on business studies, accounting, finance, entrepreneurship, communication, and leadership.',
            'content' => ['subjects' => ['Accountancy', 'Economics', 'Business Studies', 'English', 'Nepali', 'Mathematics / Social Studies', 'Computer Science', 'Entrepreneurship', 'Project Work'], 'feature_cards' => ['Strong Foundation', 'Practical Learning', 'Future Readiness']],
        ],
    ];
}
