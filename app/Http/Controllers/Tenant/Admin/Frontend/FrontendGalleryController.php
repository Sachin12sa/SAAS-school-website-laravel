<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CmsGallery;
use App\Models\CmsGalleryCategory;
use App\Models\CmsGalleryImage;
use App\Models\CmsProgram;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FrontendGalleryController extends Controller
{
    public function index()
    {
        $galleries   = CmsGallery::with(['category','program','images'])->withCount('images')->orderByDesc('id')->get();
        $categories  = CmsGalleryCategory::orderBy('name')->get();
        $programs    = CmsProgram::ordered()->get();
        return view('tenant.admin.frontend.gallery.index', compact('galleries', 'categories', 'programs'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'           => 'required|string|max:255',
            'category_id'     => 'nullable|integer',
            'program_id'      => ['nullable', Rule::exists('cms_programs', 'id')->where('tenant_id', tenant('id'))],
            'description'     => 'nullable|string',
            'thumb_image'     => 'nullable|image|max:8192',
            'show_on_website' => 'nullable',
            'main_gallery'    => 'nullable',
            'video_urls'      => 'nullable|string',
            'images.*'        => 'nullable|image|max:10240',
        ]);

        $data['tenant_id']       = tenant('id');
        $data['program_id']      = $data['program_id'] ?: null;
        $data['show_on_website'] = $request->boolean('show_on_website');
        $data['main_gallery']    = $request->boolean('main_gallery');
        unset($data['video_urls']);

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
                    'media_type' => 'image',
                    'image_path' => $file->store('cms/gallery/images', 'public'),
                    'sort_order' => $i,
                ]);
            }
        }

        $this->createVideos($gallery, $request->input('video_urls'));

        return redirect()->route('admin.frontend.galleries.index')
                         ->with('success', 'Gallery created.');
    }

    public function edit(CmsGallery $gallery)
    {
        $galleries  = CmsGallery::with(['category','program'])->withCount('images')->orderByDesc('id')->get();
        $categories = CmsGalleryCategory::orderBy('name')->get();
        $programs   = CmsProgram::ordered()->get();
        return view('tenant.admin.frontend.gallery.index', compact('galleries', 'categories', 'programs', 'gallery'));
    }

    public function update(Request $request, CmsGallery $gallery)
    {
        $data = $request->validate([
            'title'           => 'required|string|max:255',
            'category_id'     => 'nullable|integer',
            'program_id'      => ['nullable', Rule::exists('cms_programs', 'id')->where('tenant_id', tenant('id'))],
            'description'     => 'nullable|string',
            'thumb_image'     => 'nullable|image|max:8192',
            'show_on_website' => 'nullable',
            'main_gallery'    => 'nullable',
            'video_urls'      => 'nullable|string',
        ]);

        $data['program_id']      = $data['program_id'] ?: null;
        $data['show_on_website'] = $request->boolean('show_on_website');
        $data['main_gallery']    = $request->boolean('main_gallery');
        unset($data['video_urls']);

        if ($request->hasFile('thumb_image')) {
            $data['thumb_image'] = $request->file('thumb_image')->store('cms/gallery', 'public');
        }

        $gallery->update($data);
        $this->createVideos($gallery, $request->input('video_urls'));

        return redirect()->route('admin.frontend.galleries.index')
                         ->with('success', 'Gallery updated.');
    }

    /** Create video items from a newline-separated list of URLs. */
    private function createVideos(CmsGallery $gallery, ?string $urls): void
    {
        if (! $urls) {
            return;
        }

        $start = $gallery->images()->count();
        foreach (preg_split('/\r\n|\r|\n/', $urls) as $i => $line) {
            $url = trim($line);
            if ($url === '') {
                continue;
            }
            CmsGalleryImage::create([
                'tenant_id'  => tenant('id'),
                'gallery_id' => $gallery->id,
                'media_type' => 'video',
                'video_url'  => $url,
                'sort_order' => $start + $i,
            ]);
        }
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
