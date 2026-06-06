@extends('tenant.website.templates.website.layouts.app')
@section('title', 'Certificates')

@push('styles')
<style>
@media print {
    nav, footer, #scroll-top, form, .bg-navy:first-child,
    .cookie-banner { display: none !important; }
    body { background: white !important; }
    .certificate-card { break-inside: avoid; }
}
</style>
@endpush

@section('content')

@php
    $opt       = $sections['options'] ?? [];
    $pageTitle = $opt['page_title'] ?? 'Student Certificates';
    $bannerPhoto = !empty($opt['banner_photo']) ? url(Storage::url($opt['banner_photo'])) : null;
@endphp

{{-- Banner --}}
<div class="bg-navy py-14 px-6" @if($bannerPhoto) style="background-image:url('{{ $bannerPhoto }}');background-size:cover;background-position:center;" @endif>
    <div class="max-w-7xl mx-auto" @if($bannerPhoto) style="background:rgba(7,23,46,0.72);padding:2rem;border-radius:.75rem;" @endif>
        <h1 class="font-display text-4xl md:text-5xl font-bold text-white">{{ $pageTitle }}</h1>
        <p class="text-white/60 mt-2 text-sm">Verify your identity to access available certificates.</p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-6 py-14">

    {{-- Search Form --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 mb-10">
        <h2 class="font-display text-xl font-semibold text-navy mb-2">Find Your Certificates</h2>
        <p class="text-sm text-gray-500 mb-6">Enter your roll number or admission number to look up your record.</p>
        <form method="GET" action="{{ route('certificates') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">Roll Number</label>
                <input type="text" name="roll_number" value="{{ request('roll_number') }}"
                       placeholder="e.g. 101"
                       class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy/20 focus:border-navy transition">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">Admission Number</label>
                <input type="text" name="admission_number" value="{{ request('admission_number') }}"
                       placeholder="e.g. ADM-2024-001"
                       class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy/20 focus:border-navy transition">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-navy text-white rounded-lg px-6 py-2.5 text-sm font-semibold hover:bg-navy/90 transition">
                    Find Record
                </button>
            </div>
        </form>
    </div>

    @if (request('roll_number') || request('admission_number'))
        @if (!$student)
            <div class="bg-red-50 border border-red-100 rounded-xl p-6 text-center text-red-600 mb-10">
                <p class="text-lg font-semibold mb-1">Student Not Found</p>
                <p class="text-sm">No matching student record found. Please check your roll number or admission number.</p>
            </div>
        @else
            {{-- Student Info --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8 flex items-center gap-5">
                @if (!empty($student->profile_pic))
                    <img src="{{ url(Storage::url($student->profile_pic)) }}" class="w-16 h-16 rounded-xl object-cover border border-gray-100" alt="">
                @else
                    <div class="w-16 h-16 rounded-xl bg-navy/10 flex items-center justify-center font-display text-xl font-bold text-navy">
                        {{ strtoupper(substr($student->name, 0, 1)) }}
                    </div>
                @endif
                <div>
                    <p class="font-display text-lg font-bold text-navy">{{ $student->name }} {{ $student->last_name }}</p>
                    <p class="text-sm text-gray-500 mt-0.5">
                        Roll / Admission No. <strong>{{ $student->roll_number ?: $student->admission_number ?: '—' }}</strong> &nbsp;·&nbsp;
                        Adm. <strong>{{ $student->admission_number ?? '—' }}</strong> &nbsp;·&nbsp;
                        {{ $student->myClass?->name }} / {{ $student->mySection?->name ?? 'No Section' }}
                    </p>
                </div>
            </div>
        @endif
    @endif

    {{-- Available Certificate Templates --}}
    @if ($templates->count())
        <div class="mb-4">
            <h3 class="font-display text-xl font-semibold text-navy mb-1">Available Certificates</h3>
            @if (!$student)
                <p class="text-sm text-gray-500 mb-5">Search for your student record above to request a specific certificate.</p>
            @else
                <p class="text-sm text-gray-500 mb-5">The following certificate types are available. Contact the school office to collect your printed copy.</p>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            @foreach ($templates as $template)
            <div class="bg-white rounded-2xl border border-gray-100 p-6 hover:shadow-md transition group">
                <div class="flex items-start justify-between gap-4">
                    <div class="w-12 h-12 rounded-xl bg-gold/10 flex items-center justify-center flex-shrink-0 group-hover:bg-gold/20 transition">
                        <svg class="w-6 h-6 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h4 class="font-display font-semibold text-navy text-base">{{ $template->name }}</h4>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $template->page_layout_label }} &nbsp;·&nbsp; For: {{ ucfirst($template->applicable_user) }}</p>
                    </div>
                </div>

                @if ($student)
                <div class="mt-4 pt-4 border-t border-gray-50 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-xs text-green-600 font-medium">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        Eligible
                    </span>
                    <a href="{{ route('tenant.sms.auth.login') }}"
                       class="text-xs font-semibold text-navy hover:text-gold transition">
                        Login to download →
                    </a>
                </div>
                @else
                <div class="mt-4 pt-4 border-t border-gray-50">
                    <p class="text-xs text-gray-400">Search your student record above to check eligibility.</p>
                </div>
                @endif
            </div>
            @endforeach
        </div>

    @else
        <div class="bg-gray-50 rounded-2xl border border-gray-100 p-10 text-center">
            <div class="text-5xl mb-4">🎓</div>
            <p class="font-display text-lg text-gray-600 mb-1">No Certificates Available Yet</p>
            <p class="text-sm text-gray-400">Certificate templates have not been configured. Please contact your school administration.</p>
        </div>
    @endif

    {{-- Info Box --}}
    <div class="mt-10 bg-blue-50 border border-blue-100 rounded-xl p-6">
        <h4 class="font-semibold text-blue-800 mb-2">How to collect your certificate</h4>
        <ol class="text-sm text-blue-700 space-y-1.5 list-decimal list-inside">
            <li>Search your student record using roll number or admission number above.</li>
            <li>Verify that your details are correct.</li>
            <li>Login to your student portal or visit the school office with a valid ID.</li>
            <li>Request the certificate; it will be printed and handed over within the processing time.</li>
        </ol>
        @if (!empty($settings['mobile_no']))
            <p class="text-xs text-blue-600 mt-4">
                For assistance, call: <a href="tel:{{ $settings['mobile_no'] }}" class="font-semibold underline">{{ $settings['mobile_no'] }}</a>
            </p>
        @endif
    </div>

</div>

@endsection
