<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsPartner;
use App\Models\CmsProgram;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FrontendPartnerController extends Controller
{
    public function index()
    {
        CmsPartner::seedDefaults();

        $partners = CmsPartner::ordered()->withCount('programs')->get();

        return view('tenant.admin.frontend.partners.index', compact('partners'));
    }

    public function create()
    {
        $partner  = new CmsPartner(['category' => 'academic', 'is_published' => true]);
        $programs = CmsProgram::ordered()->get();

        return view('tenant.admin.frontend.partners.form', compact('partner', 'programs'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $this->apply($partner = new CmsPartner, $request, $data);
        $partner->tenant_id  = tenant('id');
        $partner->sort_order = (CmsPartner::max('sort_order') ?? 0) + 1;
        $partner->save();
        $this->syncPrograms($partner, $request);

        return redirect()->route('admin.frontend.partners.index')->with('success', 'Partner created.');
    }

    public function edit(CmsPartner $partner)
    {
        $programs = CmsProgram::ordered()->get();
        $partner->load('programs');

        return view('tenant.admin.frontend.partners.form', compact('partner', 'programs'));
    }

    public function update(Request $request, CmsPartner $partner)
    {
        $data = $this->validateData($request);
        $this->apply($partner, $request, $data);
        $partner->save();
        $this->syncPrograms($partner, $request);

        return redirect()->route('admin.frontend.partners.index')->with('success', 'Partner updated.');
    }

    public function destroy(CmsPartner $partner)
    {
        if ($partner->logo) {
            Storage::disk('public')->delete($partner->logo);
        }
        $partner->delete();

        return back()->with('success', 'Partner deleted.');
    }

    public function restoreDefaults()
    {
        $created = CmsPartner::seedDefaults();

        return back()->with('success', $created > 0
            ? "Added {$created} default partner".($created === 1 ? '' : 's').'.'
            : 'All default partners are already present.');
    }

    // ── helpers ──────────────────────────────────────────────────────────────

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'category'    => ['required', Rule::in(['academic', 'co_curricular'])],
            'description' => ['nullable', 'string', 'max:500'],
            'url'         => ['nullable', 'url', 'max:255'],
            'logo'        => ['nullable', 'image', 'max:2048'],
            'is_published' => ['nullable', 'boolean'],
            'programs'    => ['nullable', 'array'],
            'programs.*'  => ['integer'],
        ]);
    }

    private function apply(CmsPartner $partner, Request $request, array $data): void
    {
        $partner->name         = $data['name'];
        $partner->category     = $data['category'];
        $partner->description  = $data['description'] ?? null;
        $partner->url          = $data['url'] ?? null;
        $partner->is_published = $request->boolean('is_published');

        if ($request->hasFile('logo')) {
            if ($partner->logo) {
                Storage::disk('public')->delete($partner->logo);
            }
            $partner->logo = $request->file('logo')->store('cms/partners', 'public');
        }
    }

    private function syncPrograms(CmsPartner $partner, Request $request): void
    {
        $valid = CmsProgram::whereIn('id', $request->input('programs', []))->pluck('id');
        $sync  = $valid->mapWithKeys(fn ($id) => [$id => ['tenant_id' => tenant('id')]])->all();
        $partner->programs()->sync($sync);
    }
}
