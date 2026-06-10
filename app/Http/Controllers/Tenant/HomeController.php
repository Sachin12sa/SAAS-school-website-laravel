<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\CmsFeature;
use App\Models\CmsGallery;
use App\Models\CmsPageSection;
use App\Models\CmsProgram;
use App\Models\CmsSlider;
use App\Models\Event;
use App\Models\Faq;
use App\Models\NewsPost;
use App\Models\PageHero;
use App\Models\Page;
use App\Models\PageBlock;
use App\Models\SiteSetting;
use App\Models\TeacherWebsite;
use App\Models\Testimonial;
use App\Support\WebsiteTemplate;

class HomeController extends Controller
{
    public function index()
    {
        $news         = NewsPost::published()->where('show_on_website', true)->latest()->with(['author', 'tags'])->take(3)->get();
        $events       = Event::upcoming()->take(3)->get();

        // Academic calendar — upcoming holidays and events for navbar dropdown + homepage block
        $calendarEvents = CalendarEvent::whereIn('audience', ['all', 'students', 'parents'])
            ->where('start_date', '>=', now())
            ->where('start_date', '<=', now()->addDays(30))
            ->orderBy('start_date')
            ->limit(5)
            ->get();
        $teachers     = TeacherWebsite::featured()->ordered()->take(4)->get();
        $testimonials = Testimonial::featured()->take(3)->get();
        $page         = Page::with('visibleBlocks')->bySlug('home')->first();
        $blocks       = PageBlock::homepageBlocks();
        $settings     = SiteSetting::pluck('value', 'key')->toArray();

        // CMS page section configs from the admin frontend panel
        $sections = CmsPageSection::forPage(tenant('id'), 'home');

        // CMS content blocks from the admin
        $homeHero  = PageHero::forPage('home');
        $sliders   = CmsSlider::where('is_active', true)->orderBy('sort_order')->get();
        $features  = CmsFeature::orderBy('sort_order')->take(6)->get();
        $faqs      = Faq::visible()->take(12)->get();
        $galleries = CmsGallery::with('images')
                        ->where('show_on_website', true)
                        ->orderBy('sort_order')
                        ->take(8)
                        ->get();

        // Dynamic academic programs for the home-page programs section.
        $programs = CmsProgram::published()->where('show_on_home', true)->ordered()->get();

        return view(WebsiteTemplate::view('home'), compact(
            'page', 'news', 'events', 'teachers', 'testimonials', 'settings', 'sections',
            'sliders', 'features', 'faqs', 'galleries', 'homeHero', 'blocks', 'calendarEvents',
            'programs'
        ));
    }
}
