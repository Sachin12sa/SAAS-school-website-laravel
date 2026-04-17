<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialAdminController extends Controller
{
    public function index()
    {
        $testimonials = Testimonial::latest()->paginate(15);
        return view('tenant.website.admin.testimonials.index', compact('testimonials'));
    }

    public function store(Request $request)
    {
        Testimonial::create($request->validate([
            'author_name'  => ['required', 'string', 'max:150'],
            'author_title' => ['nullable', 'string', 'max:200'],
            'content'      => ['required', 'string'],
            'rating'       => ['required', 'integer', 'min:1', 'max:5'],
            'is_featured'  => ['nullable'],
        ]) + ['is_featured' => $request->boolean('is_featured')]);

        return back()->with('success', 'Testimonial added.');
    }

    public function update(Request $request, Testimonial $testimonial)
    {
        $testimonial->update($request->validate([
            'author_name'  => ['required', 'string', 'max:150'],
            'author_title' => ['nullable', 'string', 'max:200'],
            'content'      => ['required', 'string'],
            'rating'       => ['required', 'integer', 'min:1', 'max:5'],
            'is_featured'  => ['nullable'],
        ]) + ['is_featured' => $request->boolean('is_featured')]);

        return back()->with('success', 'Testimonial updated.');
    }

    public function destroy(Testimonial $testimonial)
    {
        $testimonial->delete();
        return back()->with('success', 'Testimonial deleted.');
    }
}