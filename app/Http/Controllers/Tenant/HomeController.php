<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CmsPageSection;
use App\Models\Event;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\TeacherWebsite;
use App\Models\Testimonial;

class HomeController extends Controller
{
    public function index()
    {
        $news         = NewsPost::published()->latest()->with(['author', 'tags'])->take(3)->get();
        $events       = Event::upcoming()->take(3)->get();
        $teachers     = TeacherWebsite::featured()->ordered()->take(4)->get();
        $testimonials = Testimonial::featured()->take(3)->get();
        $page         = Page::with('visibleBlocks')->bySlug('home')->first();
        $settings     = SiteSetting::pluck('value', 'key')->toArray();

        // CMS page section configs from the admin frontend panel
        $sections = CmsPageSection::forPage(tenant('id'), 'home');

        return view('tenant.website.home', compact(
            'page', 'news', 'events', 'teachers', 'testimonials', 'settings', 'sections'
        ));
    }
}