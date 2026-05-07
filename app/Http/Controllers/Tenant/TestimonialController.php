<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PageHero;
use App\Models\Testimonial;
use App\Support\WebsiteTemplate;

class TestimonialController extends Controller
{
    public function index()
    {
        $hero = PageHero::forPage('testimonials');

        $testimonials = Testimonial::query()
            ->orderByDesc('is_featured')
            ->orderByDesc('rating')
            ->latest()
            ->paginate(12);

        return view(WebsiteTemplate::view('testimonials.index'), compact('hero', 'testimonials'));
    }
}
