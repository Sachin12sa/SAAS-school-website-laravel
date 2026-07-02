<?php

namespace App\Http\Controllers\Central\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LandingSection;
use App\Models\Plan;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LandingPageController extends Controller
{
    public function index()
    {
        LandingSection::ensureDefaults();
        $sections = LandingSection::ordered()->get();
        $settings = PlatformSetting::all()->pluck('value', 'key');
        $plans = Plan::where('is_active', true)
            ->whereNotIn('slug', ['demo'])
            ->orderBy('price')
            ->orderBy('name')
            ->get();
        return view('central.superadmin.landing.index', compact('sections', 'settings', 'plans'));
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
            'landing_color_page_bg' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_surface' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_text' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_muted' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_primary' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_primary_dark' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_accent' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_accent_soft' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_border' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_info' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_success' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_color_danger' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
        PlatformSetting::setMany($data);
        return back()->with('success', 'Landing brand settings saved.');
    }

    private function validated(Request $request, ?LandingSection $section = null): array
    {
        $data = $request->validate([
            'key' => ['required','string','max:80', Rule::unique('landing_sections','key')->ignore($section?->id)],
            'type' => ['required', Rule::in(['hero','stats','features','steps','modules','pricing','feature_details','plan_details','demo','register','footer','ai','docs'])],
            'eyebrow' => ['nullable','string','max:255'],
            'title' => ['nullable','string','max:255'],
            'subtitle' => ['nullable','string'],
            'content' => ['nullable','string'],
            'items_json' => ['nullable','json'],
            'settings_json' => ['nullable','json'],
            'colors' => ['nullable', 'array'],
            'colors.*' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'pricing_plan_ids' => ['nullable', 'array'],
            'pricing_plan_ids.*' => ['integer', 'exists:plans,id'],
            'pricing_show_prices' => ['nullable', 'boolean'],
            'pricing_billing_cycles' => ['nullable', 'boolean'],
            'pricing_quarterly_enabled' => ['nullable', 'boolean'],
            'pricing_quarterly_discount' => ['nullable', 'numeric', 'min:0', 'max:90'],
            'pricing_yearly_enabled' => ['nullable', 'boolean'],
            'pricing_yearly_discount' => ['nullable', 'numeric', 'min:0', 'max:90'],
            'is_visible' => ['nullable','boolean'],
        ]);
        $data['items'] = filled($data['items_json'] ?? null) ? json_decode($data['items_json'], true) : null;
        $data['settings'] = filled($data['settings_json'] ?? null) ? json_decode($data['settings_json'], true) : null;
        $settings = is_array($data['settings']) ? $data['settings'] : [];
        $colors = collect($data['colors'] ?? [])
            ->filter(fn ($value) => filled($value))
            ->only(['background', 'surface', 'text', 'muted', 'accent', 'primary'])
            ->all();
        $data['settings'] = array_merge($settings, ['colors' => $colors]);
        if (in_array($data['type'] ?? null, ['pricing', 'plan_details'], true)) {
            $data['settings']['plan_ids'] = array_values(array_map('intval', $data['pricing_plan_ids'] ?? []));
            $data['settings']['show_prices'] = $request->boolean('pricing_show_prices');
        }
        if (($data['type'] ?? null) === 'pricing') {
            $data['settings']['billing_cycles_enabled'] = $request->boolean('pricing_billing_cycles');
            $data['settings']['quarterly_enabled'] = $request->boolean('pricing_quarterly_enabled');
            $data['settings']['quarterly_discount'] = (float) ($data['pricing_quarterly_discount'] ?? 0);
            $data['settings']['yearly_enabled'] = $request->boolean('pricing_yearly_enabled');
            $data['settings']['yearly_discount'] = (float) ($data['pricing_yearly_discount'] ?? 0);
        }
        $data['is_visible'] = $request->boolean('is_visible');
        unset($data['items_json'], $data['settings_json'], $data['colors'], $data['pricing_plan_ids'], $data['pricing_show_prices'],
              $data['pricing_billing_cycles'], $data['pricing_quarterly_enabled'], $data['pricing_quarterly_discount'],
              $data['pricing_yearly_enabled'], $data['pricing_yearly_discount']);
        return $data;
    }
}
