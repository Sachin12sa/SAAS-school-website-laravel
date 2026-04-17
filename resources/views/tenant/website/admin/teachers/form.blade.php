@extends('tenant.website.admin.layouts.app')
@section('title', isset($teacher) ? 'Edit teacher' : 'Add teacher')
@section('heading', isset($teacher) ? 'Edit: ' . $teacher->name : 'Add teacher')

@section('content')
    <form method="POST"
        action="{{ isset($teacher) ? route('admin.teachers.update', $teacher) : route('admin.teachers.store') }}"
        enctype="multipart/form-data" class="max-w-2xl">
        @csrf
        @if (isset($teacher))
            @method('PUT')
        @endif

        <div class="space-y-5">
            <div class="bg-white rounded-xl border border-gray-100 p-6 space-y-4">
                <h2 class="text-sm font-semibold text-gray-700 pb-3 border-b border-gray-100">Basic information</h2>

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <x-admin.field label="Full name *" name="name" :value="old('name', $teacher->name ?? '')" />
                    </div>
                    <x-admin.field label="Designation *" name="designation" :value="old('designation', $teacher->designation ?? '')" />
                    <x-admin.field label="Department" name="department" :value="old('department', $teacher->department ?? '')" />
                    <x-admin.field label="Email" name="email" type="email" :value="old('email', $teacher->email ?? '')" />
                    <x-admin.field label="Sort order" name="sort_order" type="number" :value="old('sort_order', $teacher->sort_order ?? 0)" />
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Bio</label>
                    <textarea name="bio" rows="4"
                        class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy resize-none">{{ old('bio', $teacher->bio ?? '') }}</textarea>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-100 p-6 space-y-4">
                <h2 class="text-sm font-semibold text-gray-700 pb-3 border-b border-gray-100">Photo & social</h2>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Profile photo</label>
                    @if (isset($teacher) && $teacher->photo)
                        <img src="{{ asset('storage/' . $teacher->photo) }}"
                            class="w-20 h-20 rounded-full object-cover mb-3">
                    @endif
                    <input type="file" name="photo" accept="image/*"
                        class="block w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-navy/5 file:text-navy hover:file:bg-navy/10">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <x-admin.field label="Facebook URL" name="facebook" type="url" :value="old('facebook', $teacher->facebook ?? '')" />
                    <x-admin.field label="Twitter URL" name="twitter" type="url" :value="old('twitter', $teacher->twitter ?? '')" />
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1"
                        {{ old('is_featured', $teacher->is_featured ?? false) ? 'checked' : '' }}
                        class="w-4 h-4 rounded border-gray-300">
                    <span class="text-sm text-gray-700">Feature on homepage</span>
                </label>
            </div>

            <div class="flex gap-3">
                <button type="submit"
                    class="px-7 py-3 bg-navy hover:bg-navy-mid text-white text-sm font-semibold rounded-lg transition-all hover:-translate-y-0.5">
                    {{ isset($teacher) ? 'Update teacher' : 'Add teacher' }}
                </button>
                <a href="{{ route('admin.teachers.index') }}"
                    class="px-7 py-3 border border-gray-200 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 transition-all">
                    Cancel
                </a>
            </div>
        </div>
    </form>
@endsection
