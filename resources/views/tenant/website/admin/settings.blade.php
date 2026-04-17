@extends('tenant.website.admin.layouts.app')
@section('title', 'Site Settings')
@section('heading', 'Site Settings')
@section('subheading', 'Manage your school website configuration')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf

        <div class="space-y-6">

            {{-- School identity --}}
            <div class="bg-white rounded-xl border border-gray-100 p-6">
                <h2 class="text-sm font-semibold text-gray-800 mb-5 pb-3 border-b border-gray-100">School identity</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-admin.field label="School name *" name="school_name" :value="$settings['school_name'] ?? ''" />
                    <x-admin.field label="Tagline" name="school_tagline" :value="$settings['school_tagline'] ?? ''" />
                    <x-admin.field label="Email" name="school_email" type="email" :value="$settings['school_email'] ?? ''" />
                    <x-admin.field label="Phone" name="school_phone" :value="$settings['school_phone'] ?? ''" />
                    <div class="md:col-span-2">
                        <x-admin.field label="Address" name="school_address" :value="$settings['school_address'] ?? ''" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-5 mt-5">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Logo</label>
                        @if (!empty($settings['logo']))
                            <img src="{{ asset('storage/' . $settings['logo']) }}" class="h-12 mb-2 rounded">
                        @endif
                        <input type="file" name="logo" accept="image/*"
                            class="block w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-navy/5 file:text-navy hover:file:bg-navy/10">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Favicon</label>
                        @if (!empty($settings['favicon']))
                            <img src="{{ asset('storage/' . $settings['favicon']) }}" class="h-8 mb-2">
                        @endif
                        <input type="file" name="favicon" accept="image/*"
                            class="block w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-navy/5 file:text-navy hover:file:bg-navy/10">
                    </div>
                </div>
            </div>

            {{-- Hero section --}}
            <div class="bg-white rounded-xl border border-gray-100 p-6">
                <h2 class="text-sm font-semibold text-gray-800 mb-5 pb-3 border-b border-gray-100">Homepage hero</h2>
                <div class="space-y-4">
                    <x-admin.field label="Hero headline (HTML allowed, use &lt;em&gt; for italic gold)" name="hero_headline"
                        :value="$settings['hero_headline'] ?? ''" />
                    <x-admin.field label="Hero subtext" name="hero_subtext" :value="$settings['hero_subtext'] ?? ''" />
                    <div class="flex items-center gap-3">
                        <input type="checkbox" name="admission_open" id="admission_open" value="true"
                            {{ ($settings['admission_open'] ?? 'false') === 'true' ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-gray-300 text-navy">
                        <label for="admission_open" class="text-sm text-gray-700">Admissions are currently open (shows badge
                            + Apply Now button)</label>
                    </div>
                </div>
            </div>

            {{-- Stats --}}
            <div class="bg-white rounded-xl border border-gray-100 p-6">
                <h2 class="text-sm font-semibold text-gray-800 mb-5 pb-3 border-b border-gray-100">Stats bar numbers</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <x-admin.field label="Students" name="stat_students" :value="$settings['stat_students'] ?? '1,200+'" />
                    <x-admin.field label="Teachers" name="stat_teachers" :value="$settings['stat_teachers'] ?? '80+'" />
                    <x-admin.field label="Years" name="stat_years" :value="$settings['stat_years'] ?? '30+'" />
                    <x-admin.field label="Pass rate" name="stat_rate" :value="$settings['stat_rate'] ?? '98%'" />
                </div>
            </div>

            {{-- Social --}}
            <div class="bg-white rounded-xl border border-gray-100 p-6">
                <h2 class="text-sm font-semibold text-gray-800 mb-5 pb-3 border-b border-gray-100">Social media links</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-admin.field label="Facebook URL" name="facebook" type="url" :value="$settings['facebook'] ?? ''" />
                    <x-admin.field label="Twitter URL" name="twitter" type="url" :value="$settings['twitter'] ?? ''" />
                    <x-admin.field label="Instagram URL" name="instagram" type="url" :value="$settings['instagram'] ?? ''" />
                    <x-admin.field label="YouTube URL" name="youtube" type="url" :value="$settings['youtube'] ?? ''" />
                </div>
            </div>

            {{-- SEO --}}
            <div class="bg-white rounded-xl border border-gray-100 p-6">
                <h2 class="text-sm font-semibold text-gray-800 mb-5 pb-3 border-b border-gray-100">SEO & analytics</h2>
                <div class="space-y-4">
                    <x-admin.field label="Meta title (global fallback)" name="meta_title" :value="$settings['meta_title'] ?? ''" />
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Meta description</label>
                        <textarea name="meta_description" rows="3"
                            class="w-full px-3 py-2.5 rounded-lg border border-gray-200 text-sm focus:outline-none focus:border-navy focus:ring-2 focus:ring-navy/10 resize-none">{{ $settings['meta_description'] ?? '' }}</textarea>
                    </div>
                    <x-admin.field label="Google Analytics ID (e.g. G-XXXXXXXX)" name="google_analytics"
                        :value="$settings['google_analytics'] ?? ''" />
                </div>
            </div>

            <button type="submit"
                class="px-7 py-3.5 bg-navy hover:bg-navy-mid text-white text-sm font-semibold rounded-lg transition-all hover:-translate-y-0.5 hover:shadow-md">
                Save all settings →
            </button>
        </div>
    </form>
@endsection
