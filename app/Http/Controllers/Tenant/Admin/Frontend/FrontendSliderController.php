<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsSlider;
use Illuminate\Http\Request;

class FrontendSliderController extends Controller
{
    public function index()
    {
        $sliders = CmsSlider::orderBy('sort_order')->orderByDesc('id')->get();
        return view('tenant.admin.frontend.slider.index', compact('sliders'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'page_slug'   => 'nullable|string|max:120',
            'title'       => 'nullable|string|max:255',
            'btn_text_1'  => 'nullable|string|max:100',
            'btn_url_1'   => 'nullable|string|max:255',
            'btn_text_2'  => 'nullable|string|max:100',
            'btn_url_2'   => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'position'    => 'required|in:left,right',
            'photo'       => 'nullable|image|max:8192',
        ]);

        $data['tenant_id'] = tenant('id');
        $data['page_slug'] = $data['page_slug'] ?: 'home';
        $data['sort_order'] = (int) CmsSlider::forPage($data['page_slug'])->max('sort_order') + 1;

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('cms/sliders', 'public');
        }

        CmsSlider::create($data);

        return back()->with('success', 'Hero slide added.');
    }

    public function edit(CmsSlider $slider)
    {
        $sliders = CmsSlider::orderBy('sort_order')->orderByDesc('id')->get();
        return view('tenant.admin.frontend.slider.index', compact('sliders', 'slider'));
    }

    public function update(Request $request, CmsSlider $slider)
    {
        $data = $request->validate([
            'title'       => 'nullable|string|max:255',
            'btn_text_1'  => 'nullable|string|max:100',
            'btn_url_1'   => 'nullable|string|max:255',
            'btn_text_2'  => 'nullable|string|max:100',
            'btn_url_2'   => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'position'    => 'required|in:left,right',
            'photo'       => 'nullable|image|max:8192',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('cms/sliders', 'public');
        }

        $slider->update($data);

        return back()->with('success', 'Hero slide updated.');
    }

    public function destroy(CmsSlider $slider)
    {
        $slider->delete();

        return back()->with('success', 'Hero slide deleted.');
    }
}
