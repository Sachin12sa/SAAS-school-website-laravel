@extends('tenant.website.admin.layouts.app')
@section('title', 'Pages')
@section('heading', 'CMS Pages')
@section('subheading', $pages->count() . ' total pages')

@section('actions')
    <a href="{{ route('admin.pages.create') }}"
        class="px-4 py-2 bg-navy text-white text-sm font-medium rounded-lg hover:bg-navy-mid transition-all">
        + New page
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/50">
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Title</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Slug</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Blocks</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Visibility</th>
                    <th class="px-5 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($pages as $page)
                    <tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-5 py-4">
                            <p class="font-medium text-gray-900">{{ $page->title }}</p>
                            @if($page->meta_title)
                                <p class="text-[10px] text-gray-400 mt-0.5">{{ $page->meta_title }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-gray-500 font-mono text-xs">
                            /{{ $page->slug }}
                        </td>
                        <td class="px-5 py-4 text-gray-500 text-xs">
                            {{ $page->blocks_count }} blocks
                        </td>
                        <td class="px-5 py-4">
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider {{ $page->is_visible ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $page->is_visible ? 'Visible' : 'Hidden' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.pages.edit', $page) }}"
                                    class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">Edit</a>
                                <form method="POST" action="{{ route('admin.pages.destroy', $page) }}"
                                    onsubmit="return confirm('Delete this page and all its blocks?')">
                                    @csrf @method('DELETE')
                                    <button
                                        class="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-gray-400">No pages yet. <a
                                href="{{ route('admin.pages.create') }}" class="text-gold underline">Create the first one
                                →</a></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
