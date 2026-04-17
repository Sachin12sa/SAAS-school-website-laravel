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
            'title'       => 'nullable|string|max:255',
            'btn_text_1'  => 'nullable|string|max:100',
            'btn_url_1'   => 'nullable|string|max:255',
            'btn_text_2'  => 'nullable|string|max:100',
            'btn_url_2'   => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'position'    => 'required|in:left,right',
            'photo'       => 'nullable|image|max:2048',
        ]);

        $data['tenant_id'] = tenant('id');

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('cms/sliders', 'public');
        }

        CmsSlider::create($data);

        return redirect()->route('admin.frontend.sliders.index')
                         ->with('success', 'Slider added successfully.');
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
            'photo'       => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('cms/sliders', 'public');
        }

        $slider->update($data);

        return redirect()->route('admin.frontend.sliders.index')
                         ->with('success', 'Slider updated.');
    }

    public function destroy(CmsSlider $slider)
    {
        $slider->delete();
        return redirect()->route('admin.frontend.sliders.index')
                         ->with('success', 'Slider deleted.');
    }
}
