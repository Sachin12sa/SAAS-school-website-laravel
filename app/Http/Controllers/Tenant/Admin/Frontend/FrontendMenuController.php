<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageHero;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FrontendMenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with(['allItems.parent'])
            ->orderBy('location')
            ->orderBy('name')
            ->get();

        $activeMenu = $menus->firstWhere('location', 'header')
            ?? Menu::firstOrCreate(
                ['tenant_id' => tenant('id'), 'location' => 'header'],
                ['tenant_id' => tenant('id'), 'name' => 'Main Menu', 'location' => 'header', 'is_active' => true]
            );

        $items = $activeMenu->allItems()->with('parent')->get();
        $parents = $items->whereNull('parent_id');

        return view('tenant.admin.frontend.menu.index', compact('menus', 'activeMenu', 'items', 'parents'));
    }

    public function store(Request $request)
    {
        $menu = $this->headerMenu();
        $data = $this->validatedItem($request);

        $item = MenuItem::create($data + [
            'tenant_id' => tenant('id'),
            'menu_id' => $menu->id,
            'target' => $request->input('target', '_self'),
            'sort_order' => (int) ($data['sort_order'] ?? ($menu->allItems()->max('sort_order') + 1)),
            'is_visible' => $request->boolean('is_visible', true),
            'template_key' => 'all', // items show on both templates; visibility controlled by is_visible
        ]);

        $this->ensurePageAndHero($item);

        return back()->with('success', 'Navigation item added.');
    }

    public function update(Request $request, MenuItem $menu)
    {
        abort_unless($menu->tenant_id === tenant('id'), 403);

        $data = $this->validatedItem($request);
        $data['is_visible'] = $request->boolean('is_visible');
        $data['template_key'] = 'all'; // items show on both templates
        $data['target'] = $request->input('target', '_self');

        $menu->update($data);
        $this->ensurePageAndHero($menu);

        return back()->with('success', 'Navigation item updated.');
    }

    public function togglePublish(MenuItem $menu)
    {
        abort_unless($menu->tenant_id === tenant('id'), 403);
        $menu->update(['is_visible' => ! $menu->is_visible]);

        return response()->json(['publish' => $menu->is_visible]);
    }

    public function destroy(MenuItem $menu)
    {
        abort_unless($menu->tenant_id === tenant('id'), 403);
        $menu->delete();

        return back()->with('success', 'Navigation item deleted.');
    }

    private function validatedItem(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'url' => ['required', 'string', 'max:500'],
            'target' => ['nullable', 'in:_self,_blank'],
            'parent_id' => ['nullable', 'exists:menu_items,id'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            // template_key is no longer user-selectable; always set to 'all'
        ]);
    }

    private function headerMenu(): Menu
    {
        return Menu::firstOrCreate(
            ['tenant_id' => tenant('id'), 'location' => 'header'],
            ['tenant_id' => tenant('id'), 'name' => 'Main Menu', 'location' => 'header', 'is_active' => true]
        );
    }

    private function ensurePageAndHero(MenuItem $item): void
    {
        $slug = $this->slugFromUrl($item->url);
        if (! $slug) {
            return;
        }

        Page::firstOrCreate(
            ['tenant_id' => tenant('id'), 'slug' => $slug],
            [
                'tenant_id' => tenant('id'),
                'slug' => $slug,
                'title' => $item->title,
                'content' => '',
                'is_visible' => true,
            ]
        );

        PageHero::firstOrCreate(
            ['tenant_id' => tenant('id'), 'page_slug' => $slug],
            [
                'tenant_id' => tenant('id'),
                'page_slug' => $slug,
                'page_label' => $item->title . ' Hero',
                'heading' => $item->title,
                'is_active' => true,
            ]
        );
    }

    private function slugFromUrl(?string $url): ?string
    {
        $path = trim(parse_url($url ?: '', PHP_URL_PATH) ?: '', '/');
        if ($path === '') {
            return null;
        }

        if (Str::startsWith($path, ['admin', 'sms'])) {
            return null;
        }

        return Str::slug($path);
    }
}
