<?php

namespace App\Http\Controllers\Tenant\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NewsAdminController extends Controller
{
    public function index()
    {
        $posts = NewsPost::with(['author', 'tags'])->latest()->paginate(15);
        return view('tenant.website.admin.news.index', compact('posts'));
    }

    public function create()
    {
        $tags = Tag::orderBy('name')->get();
        return view('tenant.website.admin.news.form', compact('tags'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $post = NewsPost::create($data);
        $post->tags()->sync($request->input('tag_ids', []));
        $this->bustCache();
return redirect()->route('admin.news.index', [
    'subdomain' => request()->route('subdomain')
])->with('success', 'Post published successfully.');    }

    public function edit(NewsPost $news)
    {
        $tags = Tag::orderBy('name')->get();
        return view('tenant.website.admin.news.form', ['post' => $news, 'tags' => $tags]);
    }

    public function update(Request $request, NewsPost $news)
    {
        $oldImage = $news->featured_image;
        $data = $this->validated($request, $news);
        
        // Handle image removal if requested
        if ($request->boolean('remove_featured_image')) {
            $data['featured_image'] = null;
        }

        $news->update($data);

        // Delete old image if a new one was uploaded or it was removed
        if (($request->hasFile('featured_image') || $request->boolean('remove_featured_image')) && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        $news->tags()->sync($request->input('tag_ids', []));
        $this->bustCache();
        return redirect()->route('admin.news.index')->with('success', 'Post updated.');
    }

    public function destroy(NewsPost $news)
    {
        $news->delete();
        $this->bustCache();
        return back()->with('success', 'Post deleted.');
    }

    private function validated(Request $request, ?NewsPost $post = null): array
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:250'],
            'excerpt'          => ['nullable', 'string', 'max:400'],
            'body'             => ['required', 'string'],
            'status'           => ['required', 'in:draft,published'],
            'is_featured'      => ['nullable', 'boolean'],
            'published_at'     => ['nullable', 'date'],
            'meta_title'       => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:400'],
            'featured_image'   => ['nullable', 'image', 'max:4096'],
        ]);

        if (!$post) {
            // New post: set slug and author
            $data['slug']      = Str::slug($data['title']) . '-' . Str::random(4);
            $data['author_id'] = $request->user()->id;
        }

        $data['is_featured']  = $request->boolean('is_featured');
        
        // Only set default published_at if it's currently null or we are creating
        if ($data['status'] === 'published') {
            $data['published_at'] = $data['published_at'] ?? ($post->published_at ?? now());
        }

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('tenant/news', 'public');
        } else {
            unset($data['featured_image']);
        }

        return $data;
    }

    private function bustCache(): void
    {
        Cache::forget('home_news_' . tenant('id'));
    }
}