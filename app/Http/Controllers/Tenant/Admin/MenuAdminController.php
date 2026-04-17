<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MenuAdminController extends Controller
{
    public function index()
    {
        $menus = Menu::with(['allItems'])->get();
        return view('tenant.website.admin.menus.index', compact('menus'));
    }

    public function store(Request $request)
    {
        Menu::create($request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'location'  => ['required', 'in:header,footer,sidebar'],
            'is_active' => ['nullable'],
        ]) + ['is_active' => $request->boolean('is_active', true)]);

        $this->bustCache();
        return back()->with('success', 'Menu created.');
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();
        $this->bustCache();
        return back()->with('success', 'Menu deleted.');
    }

    // Add item to a menu
    public function addItem(Request $request, Menu $menu)
    {
        MenuItem::create($request->validate([
            'title'     => ['required', 'string', 'max:100'],
            'url'       => ['required', 'string', 'max:500'],
            'target'    => ['nullable', 'in:_self,_blank'],
            'parent_id' => ['nullable', 'exists:menu_items,id'],
        ]) + [
            'menu_id'    => $menu->id,
            'tenant_id'  => tenant('id'),
            'sort_order' => MenuItem::where('menu_id', $menu->id)->max('sort_order') + 1,
            'target'     => $request->input('target', '_self'),
        ]);

        $this->bustCache();
        return back()->with('success', 'Item added.');
    }

    public function removeItem(MenuItem $item)
    {
        $item->delete();
        $this->bustCache();
        return back()->with('success', 'Item removed.');
    }

    public function sortItems(Request $request)
    {
        foreach ($request->validate(['ids' => 'required|array'])['ids'] as $order => $id) {
            MenuItem::where('id', $id)->update(['sort_order' => $order]);
        }
        $this->bustCache();
        return response()->json(['ok' => true]);
    }

    private function bustCache(): void
    {
        $id = tenant('id');
        Cache::forget("menu_header_{$id}");
        Cache::forget("menu_footer_{$id}");
    }
}