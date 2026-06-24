<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsFeature;
use App\Models\CmsGallery;
use App\Models\CmsGalleryCategory;
use App\Models\CmsGalleryImage;
use App\Models\CmsMenu;
use App\Models\CmsPageSection;
use App\Models\CmsService;
use App\Models\CmsSlider;
use App\Models\Faq;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\PageHero;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Services\Website\WebsiteDemoSeeder;

class FrontendDashboardController extends Controller
{
    public function index()
    {
        $tenantId = tenant('id');
        $settings = SiteSetting::all()->pluck('value', 'key')->toArray();

        $stats = [
            'pages' => Page::where('tenant_id', $tenantId)->count(),
            'visiblePages' => Page::where('tenant_id', $tenantId)->where('is_visible', true)->count(),
            'menus' => CmsMenu::where('tenant_id', $tenantId)->count(),
            'publishedMenus' => CmsMenu::where('tenant_id', $tenantId)->where('publish', true)->count(),
            'sliders' => CmsSlider::where('tenant_id', $tenantId)->count(),
            'activeSliders' => CmsSlider::where('tenant_id', $tenantId)->where('is_active', true)->count(),
            'galleries' => CmsGallery::where('tenant_id', $tenantId)->count(),
            'galleryImages' => CmsGalleryImage::where('tenant_id', $tenantId)->count(),
            'news' => NewsPost::where('tenant_id', $tenantId)->count(),
            'publishedNews' => NewsPost::where('tenant_id', $tenantId)->where('status', 'published')->count(),
            'services' => CmsService::where('tenant_id', $tenantId)->count(),
            'features' => CmsFeature::where('tenant_id', $tenantId)->count(),
            'faqs' => Faq::where('tenant_id', $tenantId)->count(),
            'testimonials' => Testimonial::where('tenant_id', $tenantId)->count(),
            'heroes' => PageHero::where('tenant_id', $tenantId)->count(),
            'activeHeroes' => PageHero::where('tenant_id', $tenantId)->where('is_active', true)->count(),
            'sections' => CmsPageSection::where('tenant_id', $tenantId)->count(),
        ];

        $contentMix = [
            'labels' => ['Pages', 'Menus', 'Sliders', 'Services', 'Features', 'FAQs', 'Gallery', 'News'],
            'values' => [
                $stats['pages'],
                $stats['menus'],
                $stats['sliders'],
                $stats['services'],
                $stats['features'],
                $stats['faqs'],
                $stats['galleries'],
                $stats['news'],
            ],
        ];

        $publishMix = [
            'labels' => ['Visible Pages', 'Hidden Pages', 'Published Menus', 'Draft Menus', 'Published News', 'Other News'],
            'values' => [
                $stats['visiblePages'],
                max($stats['pages'] - $stats['visiblePages'], 0),
                $stats['publishedMenus'],
                max($stats['menus'] - $stats['publishedMenus'], 0),
                $stats['publishedNews'],
                max($stats['news'] - $stats['publishedNews'], 0),
            ],
        ];

        $galleryMix = CmsGalleryCategory::where('tenant_id', $tenantId)
            ->withCount('galleries')
            ->orderByDesc('galleries_count')
            ->limit(8)
            ->get();

        $recentNews = NewsPost::where('tenant_id', $tenantId)->latest('updated_at')->limit(6)->get();
        $recentGalleries = CmsGallery::where('tenant_id', $tenantId)->with('category')->latest('updated_at')->limit(6)->get();

        return view('tenant.admin.frontend.dashboard', compact(
            'settings',
            'stats',
            'contentMix',
            'publishMix',
            'galleryMix',
            'recentNews',
            'recentGalleries'
        ));
    }

    /**
     * One-click: fill the public website with editable demo content for every
     * section (idempotent — safe to re-run, never overwrites existing content).
     */
    public function loadDemo(WebsiteDemoSeeder $seeder)
    {
        $result = $seeder->seed((string) tenant('id'));
        $total  = array_sum($result);

        return back()->with(
            $total > 0 ? 'success' : 'info',
            $total > 0
                ? "Demo website loaded — {$total} item(s) added across pages, heroes, programs, features, FAQs, testimonials and menu. Everything is editable; replace it with your school's real content anytime."
                : 'Demo website content is already loaded — nothing new to add.'
        );
    }
}
