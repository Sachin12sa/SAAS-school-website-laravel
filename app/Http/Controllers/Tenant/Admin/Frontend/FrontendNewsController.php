<?php

namespace App\Http\Controllers\Tenant\Admin\Frontend;

use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FrontendNewsController extends Controller
{
    public function index()
    {
        $newsPosts = NewsPost::orderByDesc('id')->get();
        return view('tenant.admin.frontend.news.index', compact('newsPosts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'           => 'required|string|max:255',
            'news_date'       => 'nullable|date',
            'body'            => 'required|string',
            'featured_image'  => 'nullable|image|max:8192',
            'show_on_website' => 'nullable',
        ]);

        $data['tenant_id']       = tenant('id');
        $data['slug']            = Str::slug($data['title']) . '-' . time();
        $data['status']          = 'published';
        $data['published_at']    = $data['news_date'] ?? now();
        $data['show_on_website'] = $request->boolean('show_on_website');

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('cms/news', 'public');
        }

        NewsPost::create($data);

        return redirect()->route('admin.frontend.news.index')
                         ->with('success', 'News post created.');
    }

    public function edit(NewsPost $news)
    {
        $newsPosts = NewsPost::orderByDesc('id')->get();
        return view('tenant.admin.frontend.news.index', compact('newsPosts', 'news'));
    }

    public function update(Request $request, NewsPost $news)
    {
        $data = $request->validate([
            'title'           => 'required|string|max:255',
            'news_date'       => 'nullable|date',
            'body'            => 'required|string',
            'featured_image'  => 'nullable|image|max:8192',
            'show_on_website' => 'nullable',
        ]);

        $data['show_on_website'] = $request->boolean('show_on_website');

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('cms/news', 'public');
        }

        $news->update($data);

        return redirect()->route('admin.frontend.news.index')
                         ->with('success', 'News post updated.');
    }

    public function toggleWebsite(NewsPost $news)
    {
        $news->update(['show_on_website' => !$news->show_on_website]);
        return response()->json(['status' => $news->show_on_website]);
    }

    public function destroy(NewsPost $news)
    {
        $news->delete();
        return redirect()->route('admin.frontend.news.index')
                         ->with('success', 'News post deleted.');
    }
}
