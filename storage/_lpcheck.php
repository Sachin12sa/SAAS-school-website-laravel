<?php
$admin = \App\Models\Admin::first();
\Illuminate\Support\Facades\Auth::guard('admin')->login($admin);
view()->share('errors', new \Illuminate\Support\ViewErrorBag);
$sections = \App\Models\LandingSection::ordered()->get();
$settings = \App\Models\PlatformSetting::all()->pluck('value', 'key');
$plans = \App\Models\Plan::where('is_active', true)->whereNotIn('slug', ['demo'])->orderBy('price')->get();
$html = view('central.superadmin.landing.index', compact('sections', 'settings', 'plans'))->render();
$panels = substr_count($html, 'class="lp-panel');
$secPanels = substr_count($html, 'id="panel-sec-');
$updates = substr_count($html, 'landing/' . '');
echo "total lp-panel: $panels (expect " . ($sections->count() + 2) . ")\n";
echo "section panels: $secPanels\n";
echo "brand panel: " . (str_contains($html, 'id="panel-brand"') ? 'OK' : 'MISSING') . "\n";
echo "add panel: " . (str_contains($html, 'id="panel-add"') ? 'OK' : 'MISSING') . "\n";
echo "update forms: " . substr_count($html, 'method="PUT"') . " (PUT) | delete forms: " . substr_count($html, 'method="DELETE"') . "\n";
echo "pricing plan checkboxes: " . (str_contains($html, 'pricing_plan_ids') ? 'OK' : 'none') . "\n";
