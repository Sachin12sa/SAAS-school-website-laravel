<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\HeroRequest;
use App\Models\CmsSlider;
use App\Models\PageHero;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FrontendHeroController extends Controller
{
    public function index(): View
    {
        // Auto-create missing defaults for this tenant
        PageHero::ensureDefaults();

        $heroes = PageHero::orderByRaw("FIELD(page_slug,'home','about','contact','admissions','news','events','teachers','gallery','faq')")
                          ->get();

        $template = tenant('website_template') ?: 'template_1';

        // Per page: how many slides will actually render (have content) vs. are blank.
        // A blank slide is counted by neither, so the list never claims a slide that won't show.
        $slideStats = CmsSlider::get()->groupBy('page_slug')->map(fn ($g) => [
            'shown' => $g->filter->hasContent()->count(),
            'empty' => $g->reject->hasContent()->count(),
        ]);

        return view('tenant.admin.frontend.heroes.index', compact('heroes', 'slideStats', 'template'));
    }

    public function edit(PageHero $hero): View
    {
        $template      = tenant('website_template') ?: 'template_1';
        $templateLabel = $template === 'template_2' ? 'Template 2 — Premium Plus Aurora' : 'Template 1 — Premium School';
        $slides        = CmsSlider::forPage($hero->page_slug)->ordered()->get();

        return view('tenant.admin.frontend.heroes.edit', compact('hero', 'template', 'templateLabel', 'slides'));
    }

    public function update(HeroRequest $request, PageHero $hero): RedirectResponse
    {
        $data = $request->validated();

        // Image upload
        if ($request->hasFile('bg_image')) {
            if ($hero->bg_image_path) {
                Storage::disk('public')->delete($hero->bg_image_path);
            }
            $data['bg_image_path'] = $request->file('bg_image')
                ->store("heroes/{$hero->page_slug}", 'public');
        }
        unset($data['bg_image']);

        // Checkboxes. show_rings is a Template-1-only control, so only touch it
        // when the field was actually rendered (keeps the value on Template 2).
        $data['is_active'] = $request->boolean('is_active');
        if ($request->has('show_rings')) {
            $data['show_rings'] = $request->boolean('show_rings');
        }

        // Clamp opacity
        if (isset($data['bg_image_opacity'])) {
            $op = (float) $data['bg_image_opacity'];
            $data['bg_image_opacity'] = max(0.0, min(1.0, $op > 1 ? $op / 100 : $op));
        }

        // Stats are Template-1 only. Strip empty rows when submitted; never wipe
        // the saved stats when the field is hidden (Template 2).
        if ($request->has('stats')) {
            $data['stats'] = array_values(
                array_filter((array) $data['stats'], fn ($s) => filled($s['value'] ?? null))
            ) ?: null;
        } else {
            unset($data['stats']);
        }

        $hero->update($data);

        return redirect()
            ->route('admin.frontend.heroes.index')
            ->with('success', "\"{$hero->page_label}\" updated.");
    }

    public function removeImage(PageHero $hero): RedirectResponse
    {
        if ($hero->bg_image_path) {
            Storage::disk('public')->delete($hero->bg_image_path);
            $hero->update(['bg_image_path' => null]);
        }

        return back()->with('success', 'Background image removed.');
    }
}
