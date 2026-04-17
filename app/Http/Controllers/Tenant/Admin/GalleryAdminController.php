<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\GalleryImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryAdminController extends Controller
{
    public function index()
    {
        $galleries = Gallery::withCount('images')->orderBy('sort_order')->get();
        return view('tenant.website.admin.gallery.index', compact('galleries'));
    }

    public function create()
    {
        return view('tenant.website.admin.gallery.form');
    }

    public function store(Request $request)
    {
        Gallery::create($request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
        ]));
        return redirect()->route('admin.galleries.index')->with('success', 'Gallery created.');
    }

    public function show(Gallery $gallery)
    {
        $gallery->load(['images' => fn ($q) => $q->orderBy('sort_order')]);
        return view('tenant.website.admin.gallery.show', compact('gallery'));
    }

    public function edit(Gallery $gallery)
    {
        return view('tenant.website.admin.gallery.form', compact('gallery'));
    }

    public function update(Request $request, Gallery $gallery)
    {
        $gallery->update($request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
        ]));
        return redirect()->route('admin.galleries.index')->with('success', 'Gallery updated.');
    }

    public function destroy(Gallery $gallery)
    {
        // Delete all physical files
        $gallery->images->each(fn ($img) => Storage::disk('public')->delete($img->image_path));
        $gallery->delete();
        return back()->with('success', 'Gallery deleted.');
    }

    /**
     * Handle AJAX multi-file upload (called by the drag-drop uploader).
     * Returns JSON so the JS uploader can update the UI instantly.
     */
    public function uploadImages(Request $request, Gallery $gallery)
    {
        $request->validate([
            'images'   => ['required', 'array'],
            'images.*' => ['required', 'image', 'max:8192', 'mimes:jpg,jpeg,png,webp,gif'],
        ]);

        $uploaded = [];

        foreach ($request->file('images') as $file) {
            $path = $file->store('tenant/gallery/' . $gallery->id, 'public');

            $image = GalleryImage::create([
                'gallery_id' => $gallery->id,
                'tenant_id'  => tenant('id'),
                'image_path' => $path,
                'sort_order' => GalleryImage::where('gallery_id', $gallery->id)->max('sort_order') + 1,
            ]);

            $uploaded[] = [
                'id'  => $image->id,
                'url' => asset('storage/' . $path),
            ];
        }

        return response()->json(['uploaded' => $uploaded]);
    }

    public function deleteImage(Request $request, Gallery $gallery, GalleryImage $image)
    {
        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }
        return back()->with('success', 'Image deleted.');
    }

    public function sortImages(Request $request, Gallery $gallery)
    {
        foreach ($request->validate(['ids' => 'required|array'])['ids'] as $order => $id) {
            GalleryImage::where('id', $id)->where('gallery_id', $gallery->id)
                        ->update(['sort_order' => $order]);
        }
        return response()->json(['ok' => true]);
    }
}