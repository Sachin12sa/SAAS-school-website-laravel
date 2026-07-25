<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\LandingSection;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Support\PlanFeatureCatalog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class LandingController extends Controller
{
    /**
     * Home-page data cache. The landing page is the most-hit anonymous page;
     * caching its queries keeps it nearly DB-free under traffic spikes.
     * Short TTL + explicit bustCache() from the Super Admin CMS/popup
     * controllers, so edits still show up immediately.
     */
    public const INDEX_CACHE_KEY = 'landing:index-data';

    public static function bustCache(): void
    {
        Cache::forget(self::INDEX_CACHE_KEY);
    }

    public function index()
    {
        $data = Cache::remember(self::INDEX_CACHE_KEY, 120, function () {
            if (! LandingSection::query()->exists()) {
                LandingSection::seedDefaults();
            }

            return [
                'schoolCount' => Tenant::where('status', 'active')->count(),
                'plans' => $this->activePlans(),
                'sections' => LandingSection::visible()->ordered()->get()->keyBy('key'),
                'landingSettings' => $this->landingSettings(),
                'popup' => \App\Models\LandingPopup::current(),
            ];
        });

        // Popup banner: the active one, or a specific one when Super Admin previews.
        $landingPopup = request('preview_popup')
            ? \App\Models\LandingPopup::find(request('preview_popup'))
            : $data['popup'];

        return view('central.landing', [
            'schoolCount' => $data['schoolCount'],
            'plans' => $data['plans'],
            'sections' => $data['sections'],
            'landingSettings' => $data['landingSettings'],
            'landingPopup' => $landingPopup,
        ]);
    }

    public function features()
    {
        $sections = LandingSection::whereIn('key', ['feature_details', 'footer'])->get()->keyBy('key');
        $section = $sections->get('feature_details');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();

        return view('central.landing_features', compact('section', 'footer', 'landingSettings'));
    }

    public function ai()
    {
        $sections = LandingSection::whereIn('key', ['footer'])->get()->keyBy('key');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();

        return view('central.landing_ai', compact('footer', 'landingSettings'));
    }

    public function how()
    {
        $sections = LandingSection::whereIn('key', ['footer'])->get()->keyBy('key');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();

        return view('central.landing_how', compact('footer', 'landingSettings'));
    }

    public function modules()
    {
        $sections = LandingSection::whereIn('key', ['modules', 'footer'])->get()->keyBy('key');
        $section = $sections->get('modules');
        $footer = $sections->get('footer');
        $featureGroups = PlanFeatureCatalog::groups();
        $landingSettings = $this->landingSettings();

        // Which active plans include each feature → drives the "Available in" badges
        $activePlans = $this->activePlans();
        $planMatrix = [];
        foreach ($featureGroups as $features) {
            foreach ($features as $key => $meta) {
                $planMatrix[$key] = $activePlans
                    ->filter(fn ($plan) => in_array($key, $plan->features ?? [], true))
                    ->pluck('name')
                    ->all();
            }
        }

        return view('central.landing_modules', compact('section', 'footer', 'featureGroups', 'landingSettings', 'planMatrix'));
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

        // Resilience: if the saved selection is stale (e.g. plans were
        // restructured and the old IDs no longer exist), fall back to all
        // active plans so the pricing page always stays dynamic.
        if ($displayPlans->isEmpty()) {
            $displayPlans = $plans;
        }
        $featureGroups = PlanFeatureCatalog::groups();
        $landingSettings = $this->landingSettings();
        $showPrices = array_key_exists('show_prices', $section?->settings ?? [])
            ? (bool) $section?->settings['show_prices']
            : true;

        // Same cycles + discounts as the home #pricing section and billing.
        $billingCycles = \App\Support\BillingCycles::enabled();

        return view('central.landing_plans', compact('section', 'footer', 'displayPlans', 'featureGroups', 'landingSettings', 'showPrices', 'billingCycles'));
    }

    public function faqs()
    {
        $sections = LandingSection::whereIn('key', ['footer'])->get()->keyBy('key');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();
        $plans = $this->activePlans();

        return view('central.landing_faqs', compact('footer', 'landingSettings', 'plans'));
    }

    public function contact()
    {
        $sections = LandingSection::whereIn('key', ['footer'])->get()->keyBy('key');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();
        // Editable contact-page content (Super Admin → Contact Page), with defaults.
        $contact = \App\Http\Controllers\Central\SuperAdmin\ContactPageController::content();

        return view('central.landing_contact', compact('footer', 'landingSettings', 'contact'));
    }

    /**
     * Privacy Policy / Terms of Service — shared template, $page picks content.
     */
    public function legal(string $page)
    {
        abort_unless(in_array($page, ['privacy', 'terms'], true), 404);

        $sections = LandingSection::whereIn('key', ['footer'])->get()->keyBy('key');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();

        return view('central.landing_legal', compact('page', 'footer', 'landingSettings'));
    }

    public function docsHub()
    {
        $sections = LandingSection::whereIn('key', ['footer'])->get()->keyBy('key');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();
        $categories = \App\Support\DocsCatalog::categories();
        $grouped = \App\Support\DocsCatalog::grouped();

        return view('central.landing_docs_hub', compact('footer', 'landingSettings', 'categories', 'grouped'));
    }

    public function docsShow(string $slug)
    {
        $guide = \App\Support\DocsCatalog::load($slug);
        abort_unless((bool) $guide, 404);

        $sections = LandingSection::whereIn('key', ['footer'])->get()->keyBy('key');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();
        $categories = \App\Support\DocsCatalog::categories();
        $grouped = \App\Support\DocsCatalog::grouped();
        [$prevSlug, $nextSlug] = \App\Support\DocsCatalog::neighbours($slug);
        $guides = \App\Support\DocsCatalog::guides();
        $prev = $prevSlug ? array_merge($guides[$prevSlug], ['slug' => $prevSlug]) : null;
        $next = $nextSlug ? array_merge($guides[$nextSlug], ['slug' => $nextSlug]) : null;

        return view('central.landing_docs_show', compact('footer', 'landingSettings', 'guide', 'categories', 'grouped', 'prev', 'next'));
    }

    public function docs()
    {
        LandingSection::ensureDefaults();
        $sections = LandingSection::whereIn('key', ['docs', 'footer'])->get()->keyBy('key');
        $section = $sections->get('docs');
        $footer = $sections->get('footer');
        $landingSettings = $this->landingSettings();

        return view('central.landing_docs', compact('section', 'footer', 'landingSettings'));
    }

    /** SEO cornerstone page for a targeted search cluster (/solutions/{slug}). */
    public function solution(string $slug)
    {
        $page = \App\Support\SolutionPages::find($slug);
        abort_if($page === null, 404);

        $footer          = LandingSection::where('key', 'footer')->first();
        $landingSettings = $this->landingSettings();
        $related         = collect(\App\Support\SolutionPages::index())
            ->reject(fn ($p) => $p['slug'] === $slug)->values();

        return view('central.landing_solution', compact('page', 'related', 'footer', 'landingSettings'));
    }

    public function sitemap()
    {
        $urls = collect([
            route('landing'),
            route('landing.features'),
            route('landing.ai'),
            route('landing.how'),
            route('landing.modules'),
            route('landing.plans'),
            route('landing.docs'),
            route('landing.docs.hub'),
            route('landing.faqs'),
            route('landing.contact'),
        ]);

        foreach (\App\Support\SolutionPages::slugs() as $slug) {
            $urls->push(route('landing.solution', $slug));
        }

        foreach (array_keys(\App\Support\DocsCatalog::guides()) as $slug) {
            $urls->push(route('landing.docs.show', $slug));
        }

        return response()
            ->view('central.sitemap', compact('urls'))
            ->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        return response(
            "User-agent: *\nAllow: /\nSitemap: " . url('/sitemap.xml') . "\n",
            200,
            ['Content-Type' => 'text/plain']
        );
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
