@extends('tenant.website.admin.layouts.app')
@section('title', 'New Page')
@section('heading', 'New CMS Page')
@section('subheading', 'Create a new page on your website.')

@section('content')
    <div class="max-w-2xl bg-white rounded-xl border border-gray-100 p-8">
        <form method="POST" action="{{ route('admin.pages.store') }}" class="space-y-6">
            @csrf
            
            <div class="space-y-5">
                <x-admin.field label="Title" name="title" value="{{ old('title') }}" />
                <x-admin.field label="Slug" name="slug" value="{{ old('slug') }}" />
                
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Meta title</label>
                    <input type="text" name="meta_title" value="{{ old('meta_title') }}"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy">
                    <p class="text-[10px] text-gray-400 mt-1">SEO Title for Google results.</p>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Meta description</label>
                    <textarea name="meta_description" rows="2"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none">{{ old('meta_description') }}</textarea>
                    <p class="text-[10px] text-gray-400 mt-1">Short description for Google results.</p>
                </div>

                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_visible" checked class="w-4 h-4 rounded border-gray-300">
                    <span class="text-sm text-gray-700">Page is visible to the public</span>
                </label>
            </div>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit"
                    class="px-5 py-2.5 bg-navy text-white text-sm font-semibold rounded-lg hover:bg-navy-mid transition-all shadow-sm">
                    Create page
                </button>
                <a href="{{ route('admin.pages.index') }}"
                    class="px-5 py-2.5 bg-gray-50 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-100 transition-all">
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection
