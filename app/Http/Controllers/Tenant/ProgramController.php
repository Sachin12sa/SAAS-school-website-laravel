<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CmsPartner;
use App\Models\CmsProgram;
use App\Models\CmsSlider;
use App\Models\PageHero;
use App\Models\SiteSetting;

/**
 * Public Academics / Programs frontend.
 * Renders inside the selected website template and theme.
 */
class ProgramController extends Controller
{
    public function landing()
    {
        $programs = CmsProgram::published()->ordered()->get();
        $partners = CmsPartner::published()->ordered()->get()->groupBy('category');
        $settings = $this->settings();

        // Unified hero: the editable "programs" Page Hero is slide 1; non-empty extra
        // slides follow as a carousel. Empty slides are ignored (so they never blank it).
        $hero = PageHero::forPage('programs');
        $extraSlides = CmsSlider::forPage('programs')->active()->ordered()->get()
            ->filter(fn ($s) => filled($s->title))->values();
        $lead = $hero ? collect([(object) [
            'title'       => $hero->heading,
            'description' => $hero->subheading,
            'btn_text_1'  => $hero->primary_button_text,
            'btn_url_1'   => $hero->primary_button_url ?: '#',
            'btn_text_2'  => $hero->secondary_button_text,
            'btn_url_2'   => $hero->secondary_button_url ?: '#',
            'photo'       => $hero->bg_image_path,
        ]]) : collect();
        $heroSlides = $extraSlides->isNotEmpty() ? $lead->merge($extraSlides) : collect();

        return view('tenant.website.academics.landing', [
            'school'       => $this->school(),
            'settings'     => $settings,
            'schoolPrograms' => $programs->where('level_group', 'school')->values(),
            'collegePrograms' => $programs->where('level_group', 'college')->values(),
            'partners'     => $partners,
            'hero'         => $hero,
            'heroSlides'   => $heroSlides,
        ]);
    }

    public function show(string $slug, string $tab = 'welcome')
    {
        if (! array_key_exists($tab, CmsProgram::TABS)) {
            abort(404);
        }

        $program = CmsProgram::published()->where('slug', $slug)->firstOrFail();

        $galleries = collect();
        if (in_array($tab, ['gallery', 'video'], true)) {
            $galleries = $program->galleries()
                ->where('show_on_website', true)
                ->with(['photos', 'videos'])
                ->orderBy('sort_order')
                ->get();
        }

        return view('tenant.website.academics.program', [
            'school'    => $this->school(),
            'settings'  => $this->settings(),
            'program'   => $program,
            'tab'       => $tab,
            'galleries' => $galleries,
            'partners'  => CmsPartner::published()->ordered()->get()->groupBy('category'),
        ]);
    }

    private function settings(): array
    {
        return SiteSetting::pluck('value', 'key')->toArray();
    }

    private function school(): array
    {
        return [
            'name'    => SiteSetting::get('school_name', tenant('name') ?? 'Our School'),
            'navy'    => SiteSetting::get('primary_color', '#071A2F'),
            'email'   => SiteSetting::get('school_email'),
            'phone'   => SiteSetting::get('school_phone'),
            'domain'  => tenant('subdomain'),
        ];
    }
}
