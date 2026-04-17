<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsService;
use Illuminate\Http\Request;

class FrontendServiceController extends Controller
{
    public function index()
    {
        $services = CmsService::orderBy('sort_order')->orderByDesc('id')->get();
        return view('tenant.admin.frontend.service.index', compact('services'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'icon'        => 'nullable|string|max:100',
            'description' => 'nullable|string',
        ]);

        $data['tenant_id'] = tenant('id');
        CmsService::create($data);

        return redirect()->route('admin.frontend.services.index')
                         ->with('success', 'Service added.');
    }

    public function update(Request $request, CmsService $service)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'icon'        => 'nullable|string|max:100',
            'description' => 'nullable|string',
        ]);

        $service->update($data);

        return redirect()->route('admin.frontend.services.index')
                         ->with('success', 'Service updated.');
    }

    public function destroy(CmsService $service)
    {
        $service->delete();
        return redirect()->route('admin.frontend.services.index')
                         ->with('success', 'Service deleted.');
    }
}
