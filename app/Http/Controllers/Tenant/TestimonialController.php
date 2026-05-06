<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PageHero;
use App\Models\Testimonial;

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

        return view('tenant.website.testimonials.index', compact('hero', 'testimonials'));
    }
}
