@extends('tenant.website.admin.layouts.app')
@section('title', isset($gallery) ? 'Edit gallery' : 'New gallery')
@section('heading', isset($gallery) ? 'Edit: ' . $gallery->name : 'Create gallery')

@section('content')
    <form method="POST"
        action="{{ isset($gallery) ? route('admin.galleries.update', $gallery) : route('admin.galleries.store') }}"
        class="max-w-lg">
        @csrf
        @if (isset($gallery))
            @method('PUT')
        @endif

        <div class="bg-white rounded-xl border border-gray-100 p-6 space-y-4">
            <x-admin.field label="Album name *" name="name" :value="old('name', $gallery->name ?? '')" />
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1.5">Description</label>
                <textarea name="description" rows="3"
                    class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none">{{ old('description', $gallery->description ?? '') }}</textarea>
            </div>
        </div>

        <div class="flex gap-3 mt-5">
            <button type="submit"
                class="px-7 py-3 bg-navy text-white text-sm font-semibold rounded-lg hover:bg-navy-mid transition-all">
                {{ isset($gallery) ? 'Update gallery' : 'Create gallery' }}
            </button>
            <a href="{{ route('admin.galleries.index') }}"
                class="px-7 py-3 border border-gray-200 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 transition-all">
                Cancel
            </a>
        </div>
    </form>
@endsection
