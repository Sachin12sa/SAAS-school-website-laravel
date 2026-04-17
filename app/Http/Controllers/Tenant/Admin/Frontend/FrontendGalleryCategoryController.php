<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsGalleryCategory;
use Illuminate\Http\Request;

class FrontendGalleryCategoryController extends Controller
{
    public function index()
    {
        $categories = CmsGalleryCategory::orderBy('sort_order')->orderByDesc('id')->get();
        return view('tenant.admin.frontend.gallery-category.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $data['tenant_id'] = tenant('id');
        CmsGalleryCategory::create($data);

        return redirect()->route('admin.frontend.gallery-categories.index')
                         ->with('success', 'Category added.');
    }

    public function update(Request $request, CmsGalleryCategory $galleryCategory)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $galleryCategory->update($data);

        return redirect()->route('admin.frontend.gallery-categories.index')
                         ->with('success', 'Category updated.');
    }

    public function destroy(CmsGalleryCategory $galleryCategory)
    {
        $galleryCategory->delete();
        return redirect()->route('admin.frontend.gallery-categories.index')
                         ->with('success', 'Category deleted.');
    }
}
