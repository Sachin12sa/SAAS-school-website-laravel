<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsFeature;
use Illuminate\Http\Request;

class FrontendFeatureController extends Controller
{
    public function index()
    {
        $features = CmsFeature::orderBy('sort_order')->orderByDesc('id')->get();
        return view('tenant.admin.frontend.features.index', compact('features'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'icon'        => 'nullable|string|max:100',
            'btn_text'    => 'nullable|string|max:100',
            'btn_url'     => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $data['tenant_id'] = tenant('id');
        CmsFeature::create($data);

        return redirect()->route('admin.frontend.features.index')
                         ->with('success', 'Feature added.');
    }

    public function update(Request $request, CmsFeature $feature)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'icon'        => 'nullable|string|max:100',
            'btn_text'    => 'nullable|string|max:100',
            'btn_url'     => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $feature->update($data);

        return redirect()->route('admin.frontend.features.index')
                         ->with('success', 'Feature updated.');
    }

    public function destroy(CmsFeature $feature)
    {
        $feature->delete();
        return redirect()->route('admin.frontend.features.index')
                         ->with('success', 'Feature deleted.');
    }
}
