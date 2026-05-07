<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CmsGallery;
use App\Models\PageHero;
use App\Support\WebsiteTemplate;

class GalleryController extends Controller
{
    public function index()
    {
        $galleries = CmsGallery::withCount('images')
            ->where('show_on_website', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
        $hero = PageHero::forPage('gallery');
        return view(WebsiteTemplate::view('gallery.index'), compact('galleries', 'hero'));
    }

    public function show(int $id)
    {
        $gallery = CmsGallery::with(['images' => fn ($q) => $q->orderBy('sort_order')])
            ->where('show_on_website', true)
            ->findOrFail($id);
        return view(WebsiteTemplate::view('gallery.show'), compact('gallery'));
    }
}
