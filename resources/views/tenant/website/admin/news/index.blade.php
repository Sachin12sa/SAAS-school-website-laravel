@extends('tenant.website.admin.layouts.app')
@section('title', 'News')
@section('heading', 'News posts')
@section('subheading', $posts->total() . ' total posts')

@section('actions')
    <a href="{{ route('admin.news.create') }}"
        class="px-4 py-2 bg-navy text-white text-sm font-medium rounded-lg hover:bg-navy-mid transition-all">
        + New post
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/50">
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Title</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Status
                    </th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Published
                    </th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Author
                    </th>
                    <th class="px-5 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($posts as $post)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-5 py-4">
                            <p class="font-medium text-gray-900 line-clamp-1">{{ $post->title }}</p>
                            @if ($post->tags->count())
                                <div class="flex gap-1 mt-1">
                                    @foreach ($post->tags->take(3) as $tag)
                                        <span
                                            class="text-[10px] px-2 py-0.5 rounded bg-gold/10 text-gold font-medium">{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <span
                                class="text-[11px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider
              {{ $post->status === 'published' ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $post->status }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-gray-500 text-xs">
                            {{ $post->published_at?->format('M d, Y') ?? '—' }}
                        </td>
                        <td class="px-5 py-4 text-gray-500 text-xs">{{ $post->author?->name ?? '—' }}</td>
                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.news.edit', $post) }}"
                                    class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">Edit</a>
                                <form method="POST" action="{{ route('admin.news.destroy', $post) }}"
                                    onsubmit="return confirm('Delete this post?')">
                                    @csrf @method('DELETE')
                                    <button
                                        class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-gray-400">No posts yet. <a
                                href="{{ route('admin.news.create') }}" class="text-gold underline">Create the first one
                                →</a></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($posts->hasPages())
            <div class="px-5 py-4 border-t border-gray-100">{{ $posts->links() }}</div>
        @endif
    </div>
@endsection
