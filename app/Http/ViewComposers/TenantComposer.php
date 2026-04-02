<?php

namespace App\Http\ViewComposers;

use App\Models\Menu;
use App\Models\SiteSetting;
use Illuminate\View\View;

class TenantComposer
{
    public function compose(View $view): void
    {
        // Always set safe defaults first — prevents "undefined variable" on ANY view
        $view->with([
            'settings'   => [],
            'mainMenu'   => null,
            'footerMenu' => null,
        ]);

        if (! tenancy()->initialized) {
            return;
        }

        // NO Cache::remember here — direct DB queries only
        // File cache + Eloquent objects = the exact error you're seeing
        $settings = SiteSetting::pluck('value', 'key')->toArray();

        $mainMenu = Menu::with([
            'items'          => fn ($q) => $q->whereNull('parent_id')->orderBy('sort_order'),
            'items.children' => fn ($q) => $q->orderBy('sort_order'),
        ])
        ->where('location', 'header')
        ->where('is_active', true)
        ->first();

        $footerMenu = Menu::with([
            'items' => fn ($q) => $q->orderBy('sort_order'),
        ])
        ->where('location', 'footer')
        ->where('is_active', true)
        ->first();

        $view->with(compact('settings', 'mainMenu', 'footerMenu'));
    }
}