<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\PageHero;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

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
        'gallery_mosaic' => 'Gallery Mosaic',
        'map_embed' => 'Google Map Embed',
        'admission_form' => 'Built-in Admission Form',
        'contact_form' => 'Built-in Contact Form',
        'admit_card_lookup' => 'Built-in Admit Card Lookup',
        'exam_result_lookup' => 'Built-in Exam Result Lookup',
        'certificate_lookup' => 'Built-in Certificate Lookup',
        'media' => 'Video / Media Feature',
        'cta' => 'CTA Banner',
        'faq_feed' => 'FAQ Feed',
        'testimonial_feed' => 'Testimonial Feed',
        'gallery_feed' => 'Gallery Feed',
        'news_feed' => 'News Feed',
        'events_feed' => 'Events Feed',
        'faculty_feed' => 'Faculty Feed',
        'contact_cards' => 'Contact Cards',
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
        'gallery_mosaic' => 'Use for a visual campus/activity collage using image URLs in items.',
        'map_embed' => 'Shows the live Google Map saved in Site Settings, or a custom iframe in settings.',
        'admission_form' => 'Embeds the built-in online admission form controlled from Site Settings.',
        'contact_form' => 'Embeds the built-in contact form and live map/contact settings.',
        'admit_card_lookup' => 'Embeds a button/card for the built-in admit card lookup page.',
        'exam_result_lookup' => 'Embeds a button/card for the built-in exam result lookup page.',
        'certificate_lookup' => 'Embeds a button/card for the built-in certificate lookup page.',
        'media' => 'Use for YouTube/video embed, campus tour, principal message, or map feature.',
        'cta' => 'Use for a strong action area like Apply Now, Contact, Download Form.',
        'faq_feed' => 'Automatically pulls published FAQs from the FAQ module.',
        'testimonial_feed' => 'Automatically pulls featured testimonials from the Testimonials module.',
        'gallery_feed' => 'Automatically pulls visible gallery albums/images from the Gallery module.',
        'news_feed' => 'Automatically pulls latest published news.',
        'events_feed' => 'Automatically pulls upcoming events.',
        'faculty_feed' => 'Automatically pulls featured faculty/teacher profiles.',
        'contact_cards' => 'Use for phone, email, location, hours, and social/contact details.',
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
                'page_label' => $currentPage->title . ' Hero',
                'heading' => $currentPage->title,
                'is_active' => true,
            ]
        );

        return view('tenant.admin.frontend.page-section.index', [
            'pages' => $pages,
            'page' => $currentPage,
            'hero' => $hero,
            'layouts' => self::LAYOUTS,
            'layoutGuides' => self::LAYOUT_GUIDES,
            'layoutExamples' => $this->layoutExamples(),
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

        return view('tenant.admin.frontend.page-section.edit', [
            'page' => $pageModel,
            'block' => $block,
            'layouts' => self::LAYOUTS,
            'layoutGuides' => self::LAYOUT_GUIDES,
            'layoutExamples' => $this->layoutExamples(),
            'extraJson' => json_encode($block->extra ?? new \stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'settingsJson' => json_encode($block->settings ?? new \stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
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

        foreach ($menuItems as $item) {
            $slug = $this->slugFromUrl($item->url);
            if (! $slug) {
                continue;
            }

            $page = $this->ensurePageForMenuItem($item, $slug);
            $pages->push($page);
        }

        Page::where('tenant_id', tenant('id'))
            ->where('slug', '!=', 'home')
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
                'page_label' => $item->title . ' Hero',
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

    private function layoutExamples(): array
    {
        return [
            'text' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => '#C9A227', 'max_width' => 'narrow']],
            'image_left' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => '#C9A227', 'image_position' => 'left']],
            'image_right' => ['extra' => [], 'settings' => ['background' => 'cream', 'accent' => '#C9A227', 'image_position' => 'right']],
            'image_overlay' => ['extra' => [], 'settings' => ['background' => 'dark', 'accent' => '#C9A227', 'overlay' => 'dark', 'min_height' => '420px']],
            'cards' => ['extra' => ['items' => [
                ['title' => 'Modern Classrooms', 'description' => 'Bright learning spaces with caring teachers.', 'icon' => 'book-open'],
                ['title' => 'Activities', 'description' => 'Clubs, sports, arts, and leadership opportunities.', 'icon' => 'sparkles'],
                ['title' => 'Student Support', 'description' => 'Guidance, mentoring, and regular communication.', 'icon' => 'heart'],
            ]], 'settings' => ['background' => 'white', 'accent' => '#C9A227', 'columns' => 3]],
            'bullet_list' => ['extra' => ['items' => [
                ['text' => 'Safe and supervised environment'],
                ['text' => 'Regular communication with parents'],
                ['text' => 'Balanced academic and activity routine'],
            ]], 'settings' => ['background' => 'cream', 'accent' => '#C9A227']],
            'stats' => ['extra' => ['items' => [
                ['value' => '500+', 'label' => 'Students'],
                ['value' => '40+', 'label' => 'Teachers'],
                ['value' => '26', 'label' => 'Years'],
                ['value' => '3', 'label' => 'Programs'],
            ]], 'settings' => ['background' => 'navy', 'accent' => '#C9A227']],
            'timeline' => ['extra' => ['items' => [
                ['year' => '8:00 AM', 'title' => 'Arrival', 'text' => 'Students arrive and prepare for the day.'],
                ['year' => '10:30 AM', 'title' => 'Learning Blocks', 'text' => 'Focused classroom learning and activities.'],
                ['year' => '3:30 PM', 'title' => 'Departure', 'text' => 'Safe dispersal and transport coordination.'],
            ]], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            'tabs' => ['extra' => ['items' => [
                ['title' => 'Primary', 'badge' => 'Grades 1-5', 'description' => 'Strong foundations in core learning.'],
                ['title' => 'Secondary', 'badge' => 'Grades 6-10', 'description' => 'Balanced academics and activities.'],
                ['title' => '+2', 'badge' => 'Grades 11-12', 'description' => 'Focused preparation for higher studies.'],
            ]], 'settings' => ['background' => 'cream', 'accent' => '#C9A227']],
            'steps' => ['extra' => ['items' => [
                ['title' => 'Submit Enquiry', 'description' => 'Share student and parent details.'],
                ['title' => 'Visit School', 'description' => 'Meet the admissions team.'],
                ['title' => 'Confirm Admission', 'description' => 'Complete documents and payment.'],
            ]], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            'routes' => ['extra' => ['items' => [
                ['title' => 'Route A', 'area' => 'City Center', 'time' => '7:10 AM', 'description' => 'Main road pickup points.'],
                ['title' => 'Route B', 'area' => 'North Zone', 'time' => '7:25 AM', 'description' => 'Residential pickup points.'],
                ['title' => 'Route C', 'area' => 'South Zone', 'time' => '7:35 AM', 'description' => 'Dedicated bus assistant.'],
            ]], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            'comparison' => ['extra' => ['items' => [
                ['title' => 'Academic Support', 'basic' => 'Regular classes', 'premium' => 'Mentoring + progress tracking'],
                ['title' => 'Activities', 'basic' => 'Weekly clubs', 'premium' => 'Clubs, sports, arts, leadership'],
                ['title' => 'Parent Updates', 'basic' => 'Meetings', 'premium' => 'SMS/app updates and reports'],
            ]], 'settings' => ['background' => 'white', 'accent' => '#C9A227', 'columns' => ['Feature', 'Standard', 'School Advantage']]],
            'download_list' => ['extra' => ['items' => [
                ['title' => 'Admission Form', 'description' => 'Download and submit at the school office.', 'url' => '/admissions'],
                ['title' => 'Academic Calendar', 'description' => 'Important dates and holidays.', 'url' => '#'],
                ['title' => 'Transport Form', 'description' => 'Request school transport service.', 'url' => '/transportation'],
            ]], 'settings' => ['background' => 'cream', 'accent' => '#C9A227']],
            'fee_table' => ['extra' => ['items' => [
                ['title' => 'Admission Fee', 'amount' => 'Contact office', 'note' => 'One-time charge'],
                ['title' => 'Monthly Fee', 'amount' => 'By class', 'note' => 'Payable monthly/term wise'],
                ['title' => 'Transport Fee', 'amount' => 'By route', 'note' => 'Optional service'],
            ]], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            'quote' => ['extra' => ['author' => 'Principal', 'role' => 'School Leadership'], 'settings' => ['background' => 'navy', 'accent' => '#C9A227']],
            'gallery_mosaic' => ['extra' => ['items' => [
                ['title' => 'Campus Life', 'image' => '', 'description' => 'Learning and activities'],
                ['title' => 'Events', 'image' => '', 'description' => 'Celebrations and leadership'],
                ['title' => 'Classrooms', 'image' => '', 'description' => 'Modern learning spaces'],
            ]], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            'map_embed' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => '#C9A227', 'use_site_map' => true, 'map_embed' => '']],
            'admission_form' => ['extra' => [], 'settings' => ['background' => 'cream', 'accent' => '#C9A227', 'button_text' => 'Open Admission Form']],
            'contact_form' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => '#C9A227', 'show_map' => true]],
            'admit_card_lookup' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => '#C9A227', 'url' => '/admit-card']],
            'exam_result_lookup' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => '#C9A227', 'url' => '/exam-results']],
            'certificate_lookup' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => '#C9A227', 'url' => '/certificates']],
            'media' => ['extra' => ['video_url' => 'https://www.youtube.com/embed/VIDEO_ID'], 'settings' => ['background' => 'navy', 'accent' => '#C9A227']],
            'cta' => ['extra' => [], 'settings' => ['background' => 'navy', 'accent' => '#C9A227']],
            'faq_feed' => ['extra' => ['limit' => 8], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            'testimonial_feed' => ['extra' => ['limit' => 6], 'settings' => ['background' => 'navy', 'accent' => '#C9A227']],
            'gallery_feed' => ['extra' => ['limit' => 8], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            'news_feed' => ['extra' => ['limit' => 3], 'settings' => ['background' => 'cream', 'accent' => '#C9A227']],
            'events_feed' => ['extra' => ['limit' => 4], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            'faculty_feed' => ['extra' => ['limit' => 4], 'settings' => ['background' => 'cream', 'accent' => '#C9A227']],
            'contact_cards' => ['extra' => ['items' => [
                ['title' => 'Call', 'value' => '+977-9800000000'],
                ['title' => 'Email', 'value' => 'info@example.com'],
                ['title' => 'Visit', 'value' => 'School address here'],
            ]], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
            'notice_strip' => ['extra' => ['items' => [
                ['label' => 'Admission Open', 'text' => 'Apply for the new academic session.'],
            ]], 'settings' => ['background' => 'gold', 'accent' => '#0D1B2E']],
            'custom' => ['extra' => [], 'settings' => ['background' => 'white', 'accent' => '#C9A227']],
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
}
