<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\LandingSection;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Support\PlanFeatureCatalog;
use Illuminate\Support\Collection;

class LandingController extends Controller
{
    public function index()
    {
        $schoolCount = Tenant::where('status', 'active')->count();
        $plans = $this->activePlans();

        if (! LandingSection::query()->exists()) {
            LandingSection::seedDefaults();
        }

        $sections = LandingSection::visible()->ordered()->get()->keyBy('key');
        $landingSettings = $this->landingSettings();

        return view('central.landing', compact('schoolCount', 'plans', 'sections', 'landingSettings')); 
    }

    public function features()
    {
        $sections = LandingSection::whereIn('key', ['feature_details', 'footer'])->get()->keyBy('key');
        $section = $sections->get('feature_details');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();

        return view('central.landing_features', compact('section', 'footer', 'landingSettings'));
    }

    public function modules()
    {
        $sections = LandingSection::whereIn('key', ['modules', 'footer'])->get()->keyBy('key');
        $section = $sections->get('modules');
        $footer = $sections->get('footer');
        $featureGroups = PlanFeatureCatalog::groups();
        $landingSettings = $this->landingSettings();

        return view('central.landing_modules', compact('section', 'footer', 'featureGroups', 'landingSettings'));
    }

    public function plans()
    {
        $sections = LandingSection::whereIn('key', ['plan_details', 'footer'])->get()->keyBy('key');
        $section = $sections->get('plan_details');
        $footer = $sections->get('footer');
        $plans = $this->activePlans();
        $selectedPlanIds = collect($section?->settings['plan_ids'] ?? [])->map(fn ($id) => (int) $id)->all();
        $displayPlans = empty($selectedPlanIds)
            ? $plans
            : $plans->filter(fn ($plan) => in_array($plan->id, $selectedPlanIds, true))->values();
        $featureGroups = PlanFeatureCatalog::groups();
        $landingSettings = $this->landingSettings();
        $showPrices = array_key_exists('show_prices', $section?->settings ?? [])
            ? (bool) $section?->settings['show_prices']
            : true;

        return view('central.landing_plans', compact('section', 'footer', 'displayPlans', 'featureGroups', 'landingSettings', 'showPrices'));
    }

    public function contact()
    {
        $sections = LandingSection::whereIn('key', ['footer'])->get()->keyBy('key');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();

        return view('central.landing_contact', compact('footer', 'landingSettings'));
    }

    private function activePlans(): Collection
    {
        return Plan::where('is_active', true)
            ->whereNotIn('slug', ['demo'])
            ->orderBy('price')
            ->orderBy('name')
            ->get();
    }

    private function landingSettings(): Collection
    {
        return PlatformSetting::all()->pluck('value', 'key');
    }
}
