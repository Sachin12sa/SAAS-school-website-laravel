<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class FrontendTestimonialController extends Controller
{
    public function index()
    {
        $testimonials = Testimonial::orderByDesc('id')->get();
        return view('tenant.admin.frontend.testimonial.index', compact('testimonials'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'author_name' => 'required|string|max:255',
            'surname'     => 'nullable|string|max:255',
            'rating'      => 'required|integer|min:1|max:5',
            'content'     => 'required|string',
            'avatar'      => 'nullable|image|max:8192',
        ]);

        $data['tenant_id'] = tenant('id');

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('cms/testimonials', 'public');
        }

        Testimonial::create($data);

        return redirect()->route('admin.frontend.testimonials.index')
                         ->with('success', 'Testimonial added.');
    }

    public function update(Request $request, Testimonial $testimonial)
    {
        $data = $request->validate([
            'author_name' => 'required|string|max:255',
            'surname'     => 'nullable|string|max:255',
            'rating'      => 'required|integer|min:1|max:5',
            'content'     => 'required|string',
            'avatar'      => 'nullable|image|max:8192',
        ]);

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('cms/testimonials', 'public');
        }

        $testimonial->update($data);

        return redirect()->route('admin.frontend.testimonials.index')
                         ->with('success', 'Testimonial updated.');
    }

    public function destroy(Testimonial $testimonial)
    {
        $testimonial->delete();
        return redirect()->route('admin.frontend.testimonials.index')
                         ->with('success', 'Testimonial deleted.');
    }
}
