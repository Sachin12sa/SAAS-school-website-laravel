@extends('tenant.website.admin.layouts.app')
@section('title', 'Gallery')
@section('heading', 'Gallery')
@section('subheading', $galleries->count() . ' albums')

@section('actions')
    <a href="{{ route('admin.galleries.create') }}"
        class="px-4 py-2 bg-navy text-white text-sm font-medium rounded-lg hover:bg-navy-mid transition-all">
        + New album
    </a>
@endsection

@section('content')
    @if ($galleries->isEmpty())
        <div class="text-center py-20 bg-white rounded-xl border border-gray-100">
            <p class="text-5xl mb-4">🖼️</p>
            <p class="font-semibold text-gray-600 mb-1">No galleries yet</p>
            <p class="text-sm text-gray-400 mb-6">Create an album to start uploading photos.</p>
            <a href="{{ route('admin.galleries.create') }}"
                class="px-5 py-2.5 bg-navy text-white text-sm font-semibold rounded-lg hover:bg-navy-mid transition-all">
                Create first album
            </a>
        </div>
    @else
        <div class="grid grid-cols-2 md:grid-cols-3 gap-5">
            @foreach ($galleries as $gallery)
                <div class="bg-white rounded-xl border border-gray-100 overflow-hidden hover:shadow-md transition-all group">
                    <div class="aspect-video bg-gray-100 overflow-hidden relative">
                        @if ($gallery->cover_image)
                            <img src="{{ asset('storage/' . $gallery->cover_image) }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-4xl text-gray-300">🖼️</div>
                        @endif
                        <div
                            class="absolute top-2 right-2 bg-black/50 text-white text-xs px-2 py-1 rounded-full font-medium">
                            {{ $gallery->images_count }} photos
                        </div>
                    </div>
                    <div class="p-4">
                        <h3 class="font-semibold text-navy text-sm mb-1">{{ $gallery->name }}</h3>
                        @if ($gallery->description)
                            <p class="text-xs text-gray-500 line-clamp-1 mb-3">{{ $gallery->description }}</p>
                        @endif
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.galleries.show', $gallery) }}"
                                class="flex-1 text-center py-2 text-xs font-semibold text-white bg-navy rounded-lg hover:bg-navy-mid transition-all">
                                Manage photos
                            </a>
                            <a href="{{ route('admin.galleries.edit', $gallery) }}"
                                class="px-3 py-2 text-xs text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">Edit</a>
                            <form method="POST" action="{{ route('admin.galleries.destroy', $gallery) }}"
                                onsubmit="return confirm('Delete this gallery and all its photos?')">
                                @csrf @method('DELETE')
                                <button
                                    class="px-3 py-2 text-xs text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">Del</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
