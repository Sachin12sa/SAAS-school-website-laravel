<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CmsGallery;
use App\Models\Event;
use App\Models\Faq;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\PageHero;
use App\Models\TeacherWebsite;
use App\Models\Testimonial;
use App\Support\WebsiteTemplate;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function show(Request $request, string $slug = '')
    {
        // Support Route::defaults() passing slug via request attributes
        if (empty($slug)) {
            $slug = $request->route('slug', '');
        }

        $page = Page::with('visibleBlocks')
            ->visible()
            ->where('slug', $slug)
            ->firstOrFail();

        $hero = PageHero::forPage($slug);
        $faqs = Faq::visible()->take(12)->get();
        $testimonials = Testimonial::featured()->take(6)->get();
        $galleries = CmsGallery::with('images')
            ->where('show_on_website', true)
            ->orderBy('sort_order')
            ->take(8)
            ->get();
        $news = NewsPost::published()->where('show_on_website', true)->latest()->take(3)->get();
        $events = Event::upcoming()->take(4)->get();
        $teachers = TeacherWebsite::featured()->ordered()->take(4)->get();

        return view(WebsiteTemplate::view('page'), compact('page', 'hero', 'faqs', 'testimonials', 'galleries', 'news', 'events', 'teachers'));
    }
}
