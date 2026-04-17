@extends('tenant.website.admin.layouts.app')
@section('title', isset($post) ? 'Edit post' : 'New post')
@section('heading', isset($post) ? 'Edit: ' . Str::limit($post->title, 40) : 'New post')

@section('content')
    <form method="POST" action="{{ isset($post) ? route('admin.news.update', $post) : route('admin.news.store') }}"
        enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf
        @if (isset($post))
            @method('PUT')
        @endif

        {{-- Main fields --}}
        <div class="lg:col-span-2 space-y-5">

            <div class="bg-white rounded-xl border border-gray-100 p-6 space-y-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Title *</label>
                    <input name="title" type="text" value="{{ old('title', $post->title ?? '') }}" required
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10"
                        placeholder="Post title">
                    @error('title')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Excerpt</label>
                    <textarea name="excerpt" rows="2"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 resize-none"
                        placeholder="Short summary shown in listings...">{{ old('excerpt', $post->excerpt ?? '') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Body *</label>
                    <textarea name="body" rows="16"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 resize-y font-mono"
                        placeholder="Full article content (HTML supported)...">{{ old('body', $post->body ?? '') }}</textarea>
                    @error('body')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- SEO --}}
            <div class="bg-white rounded-xl border border-gray-100 p-6 space-y-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">SEO</h3>
                <x-admin.field label="Meta title" name="meta_title" :value="old('meta_title', $post->meta_title ?? '')" />
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Meta description</label>
                    <textarea name="meta_description" rows="2"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 resize-none">{{ old('meta_description', $post->meta_description ?? '') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-5">

            {{-- Publish --}}
            <div class="bg-white rounded-xl border border-gray-100 p-5 space-y-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Publish</h3>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Status</label>
                    <select name="status"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                        <option value="draft" {{ old('status', $post->status ?? '') === 'draft' ? 'selected' : '' }}>
                            Draft</option>
                        <option value="published"
                            {{ old('status', $post->status ?? '') === 'published' ? 'selected' : '' }}>Published</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Published date</label>
                    <input type="datetime-local" name="published_at"
                        value="{{ old('published_at', isset($post) ? $post->published_at?->format('Y-m-d\TH:i') : '') }}"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1"
                        {{ old('is_featured', $post->is_featured ?? false) ? 'checked' : '' }}
                        class="w-4 h-4 rounded border-gray-300 text-navy">
                    <span class="text-sm text-gray-700">Feature this post</span>
                </label>
            </div>

            {{-- Featured image --}}
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Featured image</h3>
                @if (isset($post) && $post->featured_image)
                    <div class="relative group mb-3">
                        <img src="{{ asset('storage/' . $post->featured_image) }}"
                            class="w-full rounded-lg aspect-video object-cover transition-opacity group-hover:opacity-75">
                        <label
                            class="absolute inset-0 flex items-center justify-center bg-black/40 text-white opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer rounded-lg text-xs font-medium">
                            <input type="checkbox" name="remove_featured_image" value="1" class="hidden">
                            Click Save to remove
                        </label>
                    </div>
                    <p class="text-[10px] text-gray-400 mb-3">Check the image and save to remove it.</p>
                @endif
                <input type="file" name="featured_image" accept="image/*"
                    class="block w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-navy/5 file:text-navy hover:file:bg-navy/10">
            </div>

            {{-- Tags --}}
            @if ($tags->count())
                <div class="bg-white rounded-xl border border-gray-100 p-5">
                    <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Tags</h3>
                    <div class="space-y-2">
                        @foreach ($tags as $tag)
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}"
                                    {{ in_array($tag->id, old('tag_ids', isset($post) ? $post->tags->pluck('id')->toArray() : [])) ? 'checked' : '' }}
                                    class="w-4 h-4 rounded border-gray-300 text-navy">
                                <span class="text-sm text-gray-700">{{ $tag->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Submit --}}
            <button type="submit"
                class="w-full py-3 bg-navy hover:bg-navy-mid text-white text-sm font-semibold rounded-lg transition-all hover:shadow-md">
                {{ isset($post) ? 'Update post' : 'Create post' }}
            </button>
            <a href="{{ route('admin.news.index') }}"
                class="block text-center text-sm text-gray-400 hover:text-gray-600 mt-2">Cancel</a>
        </div>
    </form>
@endsection
