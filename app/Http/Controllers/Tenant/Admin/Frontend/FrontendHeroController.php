<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\HeroRequest;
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

        return view('tenant.admin.frontend.heroes.index', compact('heroes'));
    }

    public function edit(PageHero $hero): View
    {
        return view('tenant.admin.frontend.heroes.edit', compact('hero'));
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

        // Checkboxes
        $data['show_rings'] = $request->boolean('show_rings');
        $data['is_active']  = $request->boolean('is_active');

        // Clamp opacity
        if (isset($data['bg_image_opacity'])) {
            $op = (float) $data['bg_image_opacity'];
            $data['bg_image_opacity'] = max(0.0, min(1.0, $op > 1 ? $op / 100 : $op));
        }

        // Strip empty stat rows
        if (! empty($data['stats'])) {
            $data['stats'] = array_values(
                array_filter($data['stats'], fn ($s) => filled($s['value'] ?? null))
            );
        }
        if (empty($data['stats'])) {
            $data['stats'] = null;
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
