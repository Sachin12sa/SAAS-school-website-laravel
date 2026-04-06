<?php

namespace App\Http\ViewComposers;

use App\Models\Menu;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class TenantComposer
{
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