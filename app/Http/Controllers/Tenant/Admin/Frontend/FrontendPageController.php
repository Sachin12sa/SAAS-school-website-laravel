<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsMenu;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FrontendPageController extends Controller
{
    public function index()
    {
        $pages = Page::orderByDesc('id')->get();
        $menus = CmsMenu::where('tenant_id', tenant('id'))->orderBy('title')->get();
        return view('tenant.admin.frontend.manage-page.index', compact('pages', 'menus'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'            => 'required|string|max:255',
            'menu_id'          => 'nullable|integer',
            'content'          => 'nullable|string',
            'banner_photo'     => 'nullable|image|max:2048',
            'meta_keyword'     => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'is_visible'       => 'nullable',
        ]);

        $data['tenant_id']  = tenant('id');
        $data['slug']       = Str::slug($data['title']) . '-' . time();
        $data['url']        = '/' . Str::slug($data['title']);
        $data['is_visible'] = $request->boolean('is_visible');

        if ($request->hasFile('banner_photo')) {
            $data['banner_photo'] = $request->file('banner_photo')->store('cms/pages', 'public');
        }

        Page::create($data);

        return redirect()->route('admin.frontend.manage-page.index')
                         ->with('success', 'Page created successfully.');
    }

    public function edit(Page $page)
    {
        $menus = CmsMenu::where('tenant_id', tenant('id'))->orderBy('title')->get();
        return view('tenant.admin.frontend.manage-page.edit', compact('page', 'menus'));
    }

    public function update(Request $request, Page $page)
    {
        $data = $request->validate([
            'title'            => 'required|string|max:255',
            'menu_id'          => 'nullable|integer',
            'content'          => 'nullable|string',
            'banner_photo'     => 'nullable|image|max:2048',
            'meta_keyword'     => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'is_visible'       => 'nullable',
        ]);

        $data['is_visible'] = $request->boolean('is_visible');

        if ($request->hasFile('banner_photo')) {
            $data['banner_photo'] = $request->file('banner_photo')->store('cms/pages', 'public');
        }

        $page->update($data);

        return redirect()->route('admin.frontend.manage-page.index')
                         ->with('success', 'Page updated successfully.');
    }

    public function destroy(Page $page)
    {
        $page->delete();
        return redirect()->route('admin.frontend.manage-page.index')
                         ->with('success', 'Page deleted.');
    }
}
