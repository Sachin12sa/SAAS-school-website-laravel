<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageHero;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FrontendPageSectionController extends Controller
{
    public const LAYOUTS = [
        'text' => 'Default (text only)',
        'image_left' => 'Image Left + Text Right',
        'image_right' => 'Image Right + Text Left',
        'image_overlay' => 'Full-width Image with Overlay',
        'cards' => 'Card Grid',
        'bullet_list' => 'Bullet List',
        'stats' => 'Stats Bar',
        'timeline' => 'Timeline / Routine',
        'tabs' => 'Program Tabs',
        'steps' => 'Process Steps',
        'routes' => 'Route Cards',
        'comparison' => 'Comparison / Feature Table',
        'download_list' => 'Download / Document List',
        'fee_table' => 'Fee / Pricing Table',
        'quote' => 'Quote / Principal Message',
        'media' => 'Video / Media Feature',
        'cta' => 'CTA Banner',
        'notice_strip' => 'Notice Strip',
        'custom' => 'Custom Content',
    ];

    public const LAYOUT_GUIDES = [
        'text' => 'Best for simple page copy. Use title, content, and optional button.',
        'image_left' => 'Best for about, facilities, boarding, transport, and story sections.',
        'image_right' => 'Same as image left, but image appears on the right.',
        'image_overlay' => 'Best for strong visual banners with text over a full-width image.',
        'cards' => 'Use cards for programs, facilities, services, benefits, or highlights.',
        'bullet_list' => 'Use for rules, requirements, documents, inclusions, and quick lists.',
        'stats' => 'Use short numbers and labels. Great for fleet, results, capacity, or achievements.',
        'timeline' => 'Use for history, daily routine, transport timing, or process milestones.',
        'tabs' => 'Use for program levels, boarding routines, admission categories, or transport zones.',
        'steps' => 'Use for admissions, how transport works, application flow, or onboarding.',
        'routes' => 'Use for bus routes, coverage areas, pickup points, and route notes.',
        'comparison' => 'Use for comparing programs, facilities, packages, or school strengths.',
        'download_list' => 'Use for forms, prospectus, policies, calendars, and PDF downloads.',
        'fee_table' => 'Use for admission fees, transport fees, boarding fees, or optional charges.',
        'quote' => 'Use for principal message, founder note, vision statement, or highlighted testimony.',
        'media' => 'Use for YouTube/video embed, campus tour, principal message, or map feature.',
        'cta' => 'Use for a strong action area like Apply Now, Contact, Download Form.',
        'notice_strip' => 'Use for short notices, deadlines, alerts, or highlighted announcements.',
        'custom' => 'Use when you need custom HTML content.',
    ];

    public function index(?string $page = null)
    {
        $pages = $this->builderPages();
        $currentPage = $this->resolvePage($page, $pages);
        $currentPage->load(['blocks' => fn ($q) => $q->ordered()]);
        $hero = PageHero::firstOrCreate(
            ['tenant_id' => tenant('id'), 'page_slug' => $currentPage->slug],
            [
                'tenant_id' => tenant('id'),
                'page_slug' => $currentPage->slug,
                'page_label' => $currentPage->title.' Hero',
                'heading' => $currentPage->title,
                'is_active' => true,
            ]
        );

        $brandColors = $this->brandColors();

        return view('tenant.admin.frontend.page-section.index', [
            'pages' => $pages,
            'page' => $currentPage,
            'hero' => $hero,
            'layouts' => self::LAYOUTS,
            'layoutGuides' => self::LAYOUT_GUIDES,
            'layoutExamples' => self::layoutExamples($brandColors['accent']),
            'brandColors' => $brandColors,
        ]);
    }

    public function store(Request $request, string $page)
    {
        $pageModel = Page::where('slug', $page)->firstOrFail();
        $data = $this->validatedSection($request);
        $extra = $this->decodeJson($request, 'extra_json', 'Structured items JSON');
        $settings = $this->decodeJson($request, 'settings_json', 'Section settings JSON');
        unset($data['extra_json'], $data['settings_json']);

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('page-sections', 'public');
        }

        $order = (int) ($data['order'] ?? ($pageModel->blocks()->max('order') + 1));

        PageBlock::create($data + [
            'tenant_id' => tenant('id'),
            'page_id' => $pageModel->id,
            'type' => $data['type'],
            'extra' => $extra ?: null,
            'settings' => $settings ?: null,
            'order' => $order,
            'sort_order' => $order,
            'is_visible' => $request->boolean('is_visible', true),
        ]);

        return redirect()->route('admin.frontend.page-section.index', $pageModel->slug)
            ->with('success', 'Section added.');
    }

    public function edit(string $page, PageBlock $block)
    {
        $pageModel = Page::where('slug', $page)->firstOrFail();
        abort_unless((int) $block->page_id === (int) $pageModel->id, 404);

        $brandColors = $this->brandColors();

        return view('tenant.admin.frontend.page-section.edit', [
            'page' => $pageModel,
            'block' => $block,
            'layouts' => self::LAYOUTS,
            'layoutGuides' => self::LAYOUT_GUIDES,
            'layoutExamples' => self::layoutExamples($brandColors['accent']),
            'brandColors' => $brandColors,
            'extraJson' => json_encode($block->extra ?? new \stdClass, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'settingsJson' => json_encode($block->settings ?? new \stdClass, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function update(Request $request, string $page, PageBlock $block)
    {
        $pageModel = Page::where('slug', $page)->firstOrFail();
        abort_unless((int) $block->page_id === (int) $pageModel->id, 404);

        $data = $this->validatedSection($request);
        $data['extra'] = $this->decodeJson($request, 'extra_json', 'Structured items JSON') ?: null;
        $data['settings'] = $this->decodeJson($request, 'settings_json', 'Section settings JSON') ?: null;
        unset($data['extra_json'], $data['settings_json']);
        $data['is_visible'] = $request->boolean('is_visible');
        $data['sort_order'] = (int) ($data['order'] ?? $block->display_order);

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $request->file('image_path')->store('page-sections', 'public');
        }

        $block->update($data);

        return redirect()->route('admin.frontend.page-section.index', $pageModel->slug)
            ->with('success', 'Section updated.');
    }

    public function destroy(string $page, PageBlock $block)
    {
        $pageModel = Page::where('slug', $page)->firstOrFail();
        abort_unless((int) $block->page_id === (int) $pageModel->id, 404);
        $block->delete();

        return back()->with('success', 'Section deleted.');
    }

    private function builderPages()
    {
        $headerMenu = Menu::with('allItems')
            ->where('location', 'header')
            ->where('is_active', true)
            ->first();

        $menuItems = $headerMenu
            ? $headerMenu->allItems->sortBy('sort_order')
            : collect();

        $pages = collect();

        // Home page always appears first
        $homePage = Page::firstOrCreate(
            ['tenant_id' => tenant('id'), 'slug' => 'home'],
            ['tenant_id' => tenant('id'), 'slug' => 'home', 'title' => 'Home', 'is_visible' => true]
        );
        $pages->push($homePage);

        foreach ($menuItems as $item) {
            $slug = $this->slugFromUrl($item->url);
            if (! $slug || $slug === 'home' || in_array($slug, $this->builtInPageSlugs(), true)) {
                continue;
            }

            $page = $this->ensurePageForMenuItem($item, $slug);
            $pages->push($page);
        }

        Page::where('tenant_id', tenant('id'))
            ->whereNotIn('slug', $this->builtInPageSlugs())
            ->whereNotIn('slug', $pages->pluck('slug')->all())
            ->orderBy('title')
            ->get()
            ->each(fn ($page) => $pages->push($page));

        return $pages->unique('slug')->values();
    }

    private function resolvePage(?string $slug, $pages): Page
    {
        if ($slug) {
            return Page::where('slug', $slug)->firstOrFail();
        }

        return $pages->first()
            ?? Page::firstOrCreate(
                ['tenant_id' => tenant('id'), 'slug' => 'home'],
                ['tenant_id' => tenant('id'), 'slug' => 'home', 'title' => 'Home', 'is_visible' => true]
            );
    }

    private function ensurePageForMenuItem(MenuItem $item, string $slug): Page
    {
        $page = Page::firstOrCreate(
            ['tenant_id' => tenant('id'), 'slug' => $slug],
            [
                'tenant_id' => tenant('id'),
                'slug' => $slug,
                'title' => $item->title,
                'content' => '',
                'is_visible' => true,
            ]
        );

        PageHero::firstOrCreate(
            ['tenant_id' => tenant('id'), 'page_slug' => $slug],
            [
                'tenant_id' => tenant('id'),
                'page_slug' => $slug,
                'page_label' => $item->title.' Hero',
                'heading' => $item->title,
                'is_active' => true,
            ]
        );

        return $page;
    }

    private function slugFromUrl(?string $url): ?string
    {
        $path = trim(parse_url($url ?: '', PHP_URL_PATH) ?: '', '/');
        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http:', 'https:', 'admin', 'sms'])) {
            return null;
        }

        return Str::slug($path);
    }

    public static function layoutExamples(string $accent = '#C9A227'): array
    {
        return [
            'text' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => $accent, 'max_width' => 'narrow']],
            'image_left' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => $accent, 'image_position' => 'left']],
            'image_right' => ['extra' => [], 'settings' => ['background' => 'cream', 'accent' => $accent, 'image_position' => 'right']],
            'image_overlay' => ['extra' => [], 'settings' => ['background' => 'dark', 'accent' => $accent, 'overlay' => 'dark', 'min_height' => '420px']],
            'cards' => ['extra' => ['items' => [
                ['title' => 'Modern Classrooms', 'description' => 'Bright learning spaces with caring teachers.', 'icon' => 'book-open'],
                ['title' => 'Activities', 'description' => 'Clubs, sports, arts, and leadership opportunities.', 'icon' => 'sparkles'],
                ['title' => 'Student Support', 'description' => 'Guidance, mentoring, and regular communication.', 'icon' => 'heart'],
            ]], 'settings' => ['background' => 'white', 'accent' => $accent, 'columns' => 3]],
            'bullet_list' => ['extra' => ['items' => [
                ['text' => 'Safe and supervised environment'],
                ['text' => 'Regular communication with parents'],
                ['text' => 'Balanced academic and activity routine'],
            ]], 'settings' => ['background' => 'cream', 'accent' => $accent]],
            'stats' => ['extra' => ['items' => [
                ['value' => '500+', 'label' => 'Students'],
                ['value' => '40+', 'label' => 'Teachers'],
                ['value' => '26', 'label' => 'Years'],
                ['value' => '3', 'label' => 'Programs'],
            ]], 'settings' => ['background' => 'navy', 'accent' => $accent]],
            'timeline' => ['extra' => ['items' => [
                ['year' => '8:00 AM', 'title' => 'Arrival', 'text' => 'Students arrive and prepare for the day.'],
                ['year' => '10:30 AM', 'title' => 'Learning Blocks', 'text' => 'Focused classroom learning and activities.'],
                ['year' => '3:30 PM', 'title' => 'Departure', 'text' => 'Safe dispersal and transport coordination.'],
            ]], 'settings' => ['background' => 'white', 'accent' => $accent]],
            'tabs' => ['extra' => ['items' => [
                ['title' => 'Primary', 'badge' => 'Grades 1-5', 'description' => 'Strong foundations in core learning.'],
                ['title' => 'Secondary', 'badge' => 'Grades 6-10', 'description' => 'Balanced academics and activities.'],
                ['title' => '+2', 'badge' => 'Grades 11-12', 'description' => 'Focused preparation for higher studies.'],
            ]], 'settings' => ['background' => 'cream', 'accent' => $accent]],
            'steps' => ['extra' => ['items' => [
                ['title' => 'Submit Enquiry', 'description' => 'Share student and parent details.'],
                ['title' => 'Visit School', 'description' => 'Meet the admissions team.'],
                ['title' => 'Confirm Admission', 'description' => 'Complete documents and payment.'],
            ]], 'settings' => ['background' => 'white', 'accent' => $accent]],
            'routes' => ['extra' => ['items' => [
                ['title' => 'Route A', 'area' => 'City Center', 'time' => '7:10 AM', 'description' => 'Main road pickup points.'],
                ['title' => 'Route B', 'area' => 'North Zone', 'time' => '7:25 AM', 'description' => 'Residential pickup points.'],
                ['title' => 'Route C', 'area' => 'South Zone', 'time' => '7:35 AM', 'description' => 'Dedicated bus assistant.'],
            ]], 'settings' => ['background' => 'white', 'accent' => $accent]],
            'comparison' => ['extra' => ['items' => [
                ['title' => 'Academic Support', 'basic' => 'Regular classes', 'premium' => 'Mentoring + progress tracking'],
                ['title' => 'Activities', 'basic' => 'Weekly clubs', 'premium' => 'Clubs, sports, arts, leadership'],
                ['title' => 'Parent Updates', 'basic' => 'Meetings', 'premium' => 'SMS/app updates and reports'],
            ]], 'settings' => ['background' => 'white', 'accent' => $accent, 'columns' => ['Feature', 'Standard', 'School Advantage']]],
            'download_list' => ['extra' => ['items' => [
                ['title' => 'Admission Form', 'description' => 'Download and submit at the school office.', 'url' => '/admissions'],
                ['title' => 'Academic Calendar', 'description' => 'Important dates and holidays.', 'url' => '#'],
                ['title' => 'Transport Form', 'description' => 'Request school transport service.', 'url' => '/transportation'],
            ]], 'settings' => ['background' => 'cream', 'accent' => $accent]],
            'fee_table' => ['extra' => ['items' => [
                ['title' => 'Admission Fee', 'amount' => 'Contact office', 'note' => 'One-time charge'],
                ['title' => 'Monthly Fee', 'amount' => 'By class', 'note' => 'Payable monthly/term wise'],
                ['title' => 'Transport Fee', 'amount' => 'By route', 'note' => 'Optional service'],
            ]], 'settings' => ['background' => 'white', 'accent' => $accent]],
            'quote' => ['extra' => ['author' => 'Principal', 'role' => 'School Leadership'], 'settings' => ['background' => 'navy', 'accent' => $accent]],
            'media' => ['extra' => ['video_url' => 'https://www.youtube.com/embed/VIDEO_ID'], 'settings' => ['background' => 'navy', 'accent' => $accent]],
            'cta' => ['extra' => [], 'settings' => ['background' => 'navy', 'accent' => $accent]],
            'notice_strip' => ['extra' => ['items' => [
                ['label' => 'Admission Open', 'text' => 'Apply for the new academic session.'],
            ]], 'settings' => ['background' => 'gold', 'accent' => '#0D1B2E']],
            'custom' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => $accent]],
        ];
    }

    private function brandColors(): array
    {
        return [
            'accent'  => SiteSetting::get('accent_color', '#C9A227'),
            'primary' => SiteSetting::get('primary_color', '#0D1B2E'),
            'surface' => SiteSetting::get('surface_color', '#F8F5F0'),
        ];
    }

    private function validatedSection(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'string', 'max:80'],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'button_text' => ['nullable', 'string', 'max:100'],
            'button_url' => ['nullable', 'string', 'max:500'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            'extra_json' => ['nullable', 'string'],
            'settings_json' => ['nullable', 'string'],
        ]);
    }

    private function decodeJson(Request $request, string $field, string $label): array
    {
        if (! $request->filled($field)) {
            return [];
        }

        $decoded = json_decode($request->input($field), true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            throw ValidationException::withMessages([$field => "{$label} is not valid."]);
        }

        return $decoded;
    }

    private function builtInPageSlugs(): array
    {
        return [
            'news',
            'events',
            'gallery',
            'testimonials',
            'teachers',
            'faq',
            'admissions',
            'contact',
            'admit-card',
            'exam-results',
            'certificates',
        ];
    }
}
