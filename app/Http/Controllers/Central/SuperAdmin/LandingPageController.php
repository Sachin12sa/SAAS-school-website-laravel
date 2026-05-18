<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LandingSection;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LandingPageController extends Controller
{
    public function index()
    {
        if (! LandingSection::exists()) LandingSection::seedDefaults();
        $sections = LandingSection::ordered()->get();
        $settings = PlatformSetting::all()->pluck('value', 'key');
        return view('central.superadmin.landing.index', compact('sections', 'settings'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] = LandingSection::max('sort_order') + 1;
        LandingSection::create($data);
        return back()->with('success', 'Landing section created.');
    }

    public function update(Request $request, LandingSection $section)
    {
        $section->update($this->validated($request, $section));
        return back()->with('success', 'Landing section updated.');
    }

    public function destroy(LandingSection $section)
    {
        $section->delete();
        return back()->with('success', 'Landing section deleted.');
    }

    public function reorder(Request $request)
    {
        $data = $request->validate(['order' => ['required', 'array'], 'order.*' => ['integer', 'exists:landing_sections,id']]);
        foreach ($data['order'] as $i => $id) LandingSection::whereKey($id)->update(['sort_order' => $i + 1]);
        return response()->json(['ok' => true]);
    }

    public function seedDefaults()
    {
        LandingSection::seedDefaults(true);
        return back()->with('success', 'Default landing page content restored.');
    }

    public function updateBrand(Request $request)
    {
        $data = $request->validate([
            'landing_brand_name' => ['required','string','max:120'],
            'landing_brand_accent' => ['nullable','string','max:80'],
            'landing_topbar_text' => ['nullable','string','max:255'],
            'landing_sales_label' => ['nullable','string','max:80'],
            'landing_sales_url' => ['nullable','string','max:255'],
            'landing_meta_title' => ['required','string','max:255'],
            'landing_meta_description' => ['nullable','string'],
        ]);
        PlatformSetting::setMany($data);
        return back()->with('success', 'Landing brand settings saved.');
    }

    private function validated(Request $request, ?LandingSection $section = null): array
    {
        $data = $request->validate([
            'key' => ['required','string','max:80', Rule::unique('landing_sections','key')->ignore($section?->id)],
            'type' => ['required', Rule::in(['hero','stats','features','steps','modules','pricing','demo','register','footer'])],
            'eyebrow' => ['nullable','string','max:255'],
            'title' => ['nullable','string','max:255'],
            'subtitle' => ['nullable','string'],
            'content' => ['nullable','string'],
            'items_json' => ['nullable','json'],
            'settings_json' => ['nullable','json'],
            'is_visible' => ['nullable','boolean'],
        ]);
        $data['items'] = filled($data['items_json'] ?? null) ? json_decode($data['items_json'], true) : null;
        $data['settings'] = filled($data['settings_json'] ?? null) ? json_decode($data['settings_json'], true) : null;
        $data['is_visible'] = $request->boolean('is_visible');
        unset($data['items_json'], $data['settings_json']);
        return $data;
    }
}
