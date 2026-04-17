<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsMenu;
use Illuminate\Http\Request;

class FrontendMenuController extends Controller
{
    public function index()
    {
        $menus   = CmsMenu::where('tenant_id', tenant('id'))
            ->with('children')
            ->orderBy('position')
            ->get();

        $parents = CmsMenu::where('tenant_id', tenant('id'))
            ->whereNull('parent_id')
            ->orderBy('title')
            ->get();

        return view('tenant.admin.frontend.menu.index', compact('menus', 'parents'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'             => ['required', 'string', 'max:150'],
            'position'          => ['required', 'integer', 'min:1'],
            'publish'           => ['nullable'],
            'target_new_window' => ['nullable'],
            'is_external'       => ['nullable'],
            'external_link'     => ['nullable', 'url', 'max:500'],
            'parent_id'         => ['nullable', 'exists:cms_menus,id'],
        ]);

        CmsMenu::create([
            'tenant_id'         => tenant('id'),
            'menu_type'         => 'custom',
            'title'             => $validated['title'],
            'position'          => $validated['position'],
            'publish'           => $request->boolean('publish', true),
            'target_new_window' => $request->boolean('target_new_window'),
            'is_external'       => $request->boolean('is_external'),
            'external_link'     => $validated['external_link'] ?? null,
            'parent_id'         => $validated['parent_id'] ?? null,
        ]);

        return back()->with('success', 'Menu item added successfully.');
    }

    public function update(Request $request, CmsMenu $menu)
    {
        abort_unless($menu->tenant_id === tenant('id'), 403);

        $validated = $request->validate([
            'title'             => ['required', 'string', 'max:150'],
            'position'          => ['required', 'integer', 'min:1'],
            'publish'           => ['nullable'],
            'target_new_window' => ['nullable'],
            'is_external'       => ['nullable'],
            'external_link'     => ['nullable', 'url', 'max:500'],
            'parent_id'         => ['nullable', 'exists:cms_menus,id'],
        ]);

        $menu->update([
            'title'             => $validated['title'],
            'position'          => $validated['position'],
            'publish'           => $request->boolean('publish', true),
            'target_new_window' => $request->boolean('target_new_window'),
            'is_external'       => $request->boolean('is_external'),
            'external_link'     => $validated['external_link'] ?? null,
            'parent_id'         => $validated['parent_id'] ?? null,
        ]);

        return back()->with('success', 'Menu item updated successfully.');
    }

    public function togglePublish(CmsMenu $menu)
    {
        abort_unless($menu->tenant_id === tenant('id'), 403);
        $menu->update(['publish' => !$menu->publish]);
        return response()->json(['publish' => $menu->publish]);
    }

    public function destroy(CmsMenu $menu)
    {
        abort_unless($menu->tenant_id === tenant('id'), 403);
        $menu->delete();
        return back()->with('success', 'Menu item deleted.');
    }
}
