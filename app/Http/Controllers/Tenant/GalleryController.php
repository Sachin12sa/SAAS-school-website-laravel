<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PageHero;
use App\Models\Gallery;

class GalleryController extends Controller
{
    public function index()
    {
        $galleries = Gallery::withCount('images')->orderBy('sort_order')->get();
        $hero = PageHero::forPage('gallery');
        return view('tenant.website.gallery.index', compact('galleries', 'hero'));
    }

    public function show(int $id)
    {
        $gallery = Gallery::with('images')->findOrFail($id);
        return view('tenant.website.gallery.show', compact('gallery'));
    }
}
