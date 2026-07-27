<?php

namespace App\Http\ViewComposers;

use App\Models\Menu;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class TenantComposer
{
    /**
     * Request-level memo keyed by tenant id. This composer fires on EVERY
     * `tenant.*` view — a single admin page renders ~5-10 of them (layout,
     * header, footer, components), so without this it re-queried the header
     * menu, footer menu and settings each time (≈16 duplicate queries/page).
     * Now it queries once per request. Cleared naturally per PHP-FPM request.
     */
    private static array $memo = [];

    public function compose(View $view): void
    {
        $view->with([
            'settings'   => [],
            'mainMenu'   => null,
            'footerMenu' => null,
        ]);

        if (! tenancy()->initialized) {
            return;
        }

        // This makes route() automatically include {subdomain} on every call
        // so route('admin.news.index') works without passing subdomain manually
        URL::defaults(['subdomain' => tenant('subdomain')]);

        $view->with(static::$memo[(string) tenant('id')] ??= $this->load());
    }

    /** Query the header/footer menus + settings once (memoised above). */
    private function load(): array
    {
        // template_key is no longer used for filtering — all visible items show on both templates.
        // Visibility is controlled solely by is_visible toggle on each item.
        $mainMenu = Menu::with([
            'items'          => fn ($q) => $q->whereNull('parent_id')
                ->where('is_visible', true)
                ->orderBy('sort_order'),
            'items.children' => fn ($q) => $q->where('is_visible', true)
                ->orderBy('sort_order'),
        ])
        ->where('location', 'header')
        ->where('is_active', true)
        ->first();

        $footerMenu = Menu::with([
            'items' => fn ($q) => $q->where('is_visible', true)
                ->orderBy('sort_order'),
        ])
        ->where('location', 'footer')
        ->where('is_active', true)
        ->first();

        return [
            'settings'   => SiteSetting::pluck('value', 'key')->toArray(),
            'mainMenu'   => $mainMenu,
            'footerMenu' => $footerMenu,
        ];
    }
}
