<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsGallery;
use App\Models\CmsGalleryCategory;
use App\Models\CmsGalleryImage;
use Illuminate\Http\Request;

class FrontendGalleryController extends Controller
{
    public function index()
    {
        $galleries   = CmsGallery::with(['category','images'])->withCount('images')->orderByDesc('id')->get();
        $categories  = CmsGalleryCategory::orderBy('name')->get();
        return view('tenant.admin.frontend.gallery.index', compact('galleries', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'           => 'required|string|max:255',
            'category_id'     => 'nullable|integer',
            'description'     => 'nullable|string',
            'thumb_image'     => 'nullable|image|max:8192',
            'show_on_website' => 'nullable',
            'images.*'        => 'nullable|image|max:10240',
        ]);

        $data['tenant_id']      = tenant('id');
        $data['show_on_website'] = $request->boolean('show_on_website');

        if ($request->hasFile('thumb_image')) {
            $data['thumb_image'] = $request->file('thumb_image')->store('cms/gallery', 'public');
        }

        $gallery = CmsGallery::create($data);

        // Handle multiple image uploads
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $i => $file) {
                CmsGalleryImage::create([
                    'tenant_id'  => tenant('id'),
                    'gallery_id' => $gallery->id,
                    'image_path' => $file->store('cms/gallery/images', 'public'),
                    'sort_order' => $i,
                ]);
            }
        }

        return redirect()->route('admin.frontend.galleries.index')
                         ->with('success', 'Gallery created.');
    }

    public function edit(CmsGallery $gallery)
    {
        $galleries  = CmsGallery::with('category')->withCount('images')->orderByDesc('id')->get();
        $categories = CmsGalleryCategory::orderBy('name')->get();
        return view('tenant.admin.frontend.gallery.index', compact('galleries', 'categories', 'gallery'));
    }

    public function update(Request $request, CmsGallery $gallery)
    {
        $data = $request->validate([
            'title'           => 'required|string|max:255',
            'category_id'     => 'nullable|integer',
            'description'     => 'nullable|string',
            'thumb_image'     => 'nullable|image|max:8192',
            'show_on_website' => 'nullable',
        ]);

        $data['show_on_website'] = $request->boolean('show_on_website');

        if ($request->hasFile('thumb_image')) {
            $data['thumb_image'] = $request->file('thumb_image')->store('cms/gallery', 'public');
        }

        $gallery->update($data);

        return redirect()->route('admin.frontend.galleries.index')
                         ->with('success', 'Gallery updated.');
    }

    public function uploadImages(Request $request, CmsGallery $gallery)
    {
        $request->validate([
            'images'   => 'required|array|min:1',
            'images.*' => 'required|image|max:10240',
        ]);

        $uploaded = 0;
        foreach ($request->file('images') as $i => $file) {
            CmsGalleryImage::create([
                'tenant_id'  => tenant('id'),
                'gallery_id' => $gallery->id,
                'image_path' => $file->store('cms/gallery/images', 'public'),
                'sort_order' => $gallery->images()->count() + $i,
            ]);
            $uploaded++;
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'uploaded' => $uploaded]);
        }

        return redirect()->route('admin.frontend.galleries.index')
                         ->with('success', "{$uploaded} image(s) uploaded to \"{$gallery->title}\".");
    }

    public function deleteImage(CmsGallery $gallery, CmsGalleryImage $image)
    {
        if ($image->gallery_id !== $gallery->id) {
            abort(404);
        }
        \Storage::disk('public')->delete($image->image_path);
        $image->delete();

        if (request()->expectsJson()) {
            return response()->json(['success' => true]);
        }
        return back()->with('success', 'Image deleted.');
    }

    public function toggleWebsite(CmsGallery $gallery)
    {
        $gallery->update(['show_on_website' => !$gallery->show_on_website]);
        return response()->json(['status' => $gallery->show_on_website]);
    }

    public function destroy(CmsGallery $gallery)
    {
        $gallery->delete();
        return redirect()->route('admin.frontend.galleries.index')
                         ->with('success', 'Gallery deleted.');
    }
}
