<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageHero;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function show(Request $request, string $slug = '')
    {
        // Support Route::defaults() passing slug via request attributes
        if (empty($slug)) {
            $slug = $request->route('slug', '');
        }

        $page = Page::with('visibleBlocks')
            ->visible()
            ->where('slug', $slug)
            ->firstOrFail();

        $hero = PageHero::forPage($slug);

        return view('tenant.website.page', compact('page', 'hero'));
    }
}