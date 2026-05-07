<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PageHero;
use App\Models\NewsPost;
use App\Models\Tag;
use App\Support\WebsiteTemplate;

class NewsController extends Controller
{
    public function index()
    {
        $posts = NewsPost::published()
            ->with(['author', 'tags'])
            ->latest()
            ->paginate(9);

        $tags = Tag::withCount('newsPosts')->orderBy('news_posts_count', 'desc')->get();

        $hero = PageHero::forPage('news');
        return view(WebsiteTemplate::view('news.index'), compact('posts', 'tags', 'hero'));
    }

    public function show(string $slug)
    {
        $post = NewsPost::published()
            ->with(['author', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        // Related posts — same tags, exclude current
        $related = NewsPost::published()
            ->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $post->tags->pluck('id')))
            ->where('id', '!=', $post->id)
            ->latest()
            ->take(3)
            ->get();

        return view(WebsiteTemplate::view('news.show'), compact('post', 'related'));
    }
}
