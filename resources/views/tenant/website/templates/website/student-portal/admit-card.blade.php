@extends('tenant.website.templates.website.layouts.app')
@section('title', 'Admit Card')

@push('styles')
<style>
/* ── Admit Card Print Styles ─────────────────────────────── */
@media print {
    /* Hide everything except the admit card */
    nav, footer, #scroll-top, .page-banner-overlay,
    form, button:not(.print-hide-no), .bg-amber-50,
    script, .cookie-banner, [data-cookie],
    h2:not(#admit-card-print *),
    .bg-white:not(#admit-card-print),
    .max-w-4xl > *:not(#admit-card-print) { display: none !important; }

    body { background: white !important; margin: 0 !important; }
    main { padding: 0 !important; }

    #admit-card-print {
        display: block !important;
        width: 100% !important;
        max-width: 210mm !important;
        margin: 0 auto !important;
        border: 2px solid #0d2545 !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        page-break-inside: avoid !important;
    }

    #admit-card-print table { border-collapse: collapse !important; width: 100% !important; }
    #admit-card-print th, #admit-card-print td {
        border: 1px solid #e5e7eb !important;
        padding: 8px 12px !important;
        font-size: 11pt !important;
    }
    #admit-card-print thead { background: #f3f4f6 !important; -webkit-print-color-adjust: exact !important; }
    #admit-card-print .bg-navy {
        background: #0d2545 !important;
        color: white !important;
        -webkit-print-color-adjust: exact !important;
    }

    /* School watermark text */
    #admit-card-print::after {
        content: "OFFICIAL DOCUMENT";
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-45deg);
        font-size: 72pt;
        color: rgba(13,37,69,.04);
        pointer-events: none;
        z-index: 0;
        font-weight: 900;
        white-space: nowrap;
    }
}
</style>
@endpush

@section('content')

@php
    $opt = $sections['options'] ?? [];
    $bannerPhoto = !empty($opt['banner_photo']) ? url(Storage::url($opt['banner_photo'])) : null;
    $pageTitle   = $opt['page_title'] ?? 'Admit Card';
@endphp

{{-- Banner --}}
<div class="bg-navy py-14 px-6" @if($bannerPhoto) style="background-image:url('{{ $bannerPhoto }}');background-size:cover;background-position:center;" @endif>
    <div class="max-w-7xl mx-auto" @if($bannerPhoto) style="background:rgba(7,23,46,0.72);padding:2rem;border-radius:.75rem;" @endif>
        <h1 class="font-display text-4xl md:text-5xl font-bold text-white">{{ $pageTitle }}</h1>
        <p class="text-white/60 mt-2 text-sm">Enter your details below to view your admit card.</p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-6 py-14">

    {{-- Search Form --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 mb-10">
        <h2 class="font-display text-xl font-semibold text-navy mb-6">Find Your Admit Card</h2>
        <form method="GET" action="{{ route('admit-card') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">Roll / Admission Number <span class="text-red-500">*</span></label>
                <input type="text" name="roll_number" value="{{ request('roll_number') }}"
                       placeholder="e.g. 101 or ADM-2026-001"
                       class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy/20 focus:border-navy transition">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">Class <span class="text-red-500">*</span></label>
                <select name="class_id" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy/20 focus:border-navy transition">
                    <option value="">Select class</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-navy text-white rounded-lg px-6 py-2.5 text-sm font-semibold hover:bg-navy/90 transition">
                    Search
                </button>
            </div>
        </form>
    </div>

    @if (request('roll_number') && request('class_id'))
        @if (!$student)
            <div class="bg-red-50 border border-red-100 rounded-xl p-6 text-center text-red-600">
                <p class="text-lg font-semibold mb-1">Student Not Found</p>
                <p class="text-sm">No student with roll number <strong>{{ request('roll_number') }}</strong> found in the selected class. Please check your details.</p>
            </div>
        @else
            {{-- Student Info Card --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 mb-6">
                <div class="flex items-start gap-6">
                    @if (!empty($student->profile_pic))
                        <img src="{{ url(Storage::url($student->profile_pic)) }}" class="w-20 h-20 rounded-xl object-cover border-2 border-gray-100" alt="">
                    @else
                        <div class="w-20 h-20 rounded-xl bg-navy/10 flex items-center justify-center font-display text-2xl font-bold text-navy">
                            {{ strtoupper(substr($student->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex-1">
                        <h3 class="font-display text-xl font-bold text-navy">{{ $student->name }} {{ $student->last_name }}</h3>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-3 text-sm">
                            <div><span class="text-gray-400 block text-xs uppercase tracking-wide">Roll No.</span><span class="font-semibold text-navy">{{ $student->roll_number }}</span></div>
                            <div><span class="text-gray-400 block text-xs uppercase tracking-wide">Admission No.</span><span class="font-semibold text-navy">{{ $student->admission_number ?? '—' }}</span></div>
                            <div><span class="text-gray-400 block text-xs uppercase tracking-wide">Class</span><span class="font-semibold text-navy">{{ $student->myClass?->name ?? '—' }}</span></div>
                            <div><span class="text-gray-400 block text-xs uppercase tracking-wide">Section</span><span class="font-semibold text-navy">{{ $student->mySection?->name ?? '—' }}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Exam Selector --}}
            @if ($exams->count())
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
                    <h4 class="font-semibold text-navy mb-4">Select Exam</h4>
                    <form method="GET" action="{{ route('admit-card') }}" class="flex gap-3 flex-wrap">
                        <input type="hidden" name="roll_number" value="{{ request('roll_number') }}">
                        <input type="hidden" name="class_id"    value="{{ request('class_id') }}">
                        <select name="exam_id" class="border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy/20 focus:border-navy transition min-w-[200px]">
                            <option value="">Select exam</option>
                            @foreach ($exams as $e)
                                <option value="{{ $e->exam_id }}" {{ request('exam_id') == $e->exam_id ? 'selected' : '' }}>{{ $e->exam_name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="bg-gold text-navy rounded-lg px-5 py-2.5 text-sm font-semibold hover:bg-gold/90 transition">
                            Load Schedule
                        </button>
                    </form>
                </div>
            @endif

            {{-- Admit Card --}}
            @if ($exam && $schedule->count())
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden" id="admit-card-print">
                    {{-- Card Header --}}
                    <div class="bg-navy text-white px-8 py-6 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            @if(!empty($settings['logo']))
                                <img src="{{ url('storage/' . $settings['logo']) }}" alt="Logo" class="h-14 w-auto object-contain bg-white rounded-lg p-1">
                            @else
                                <div class="w-14 h-14 rounded-xl bg-gold/20 border border-gold/30 flex items-center justify-center font-display font-bold text-2xl text-gold">
                                    {{ strtoupper(substr($settings['school_name'] ?? 'S', 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                <p class="font-display text-lg font-bold">{{ $settings['school_name'] ?? tenant('name') }}</p>
                                @if(!empty($settings['school_address']))
                                    <p class="text-white/50 text-xs mt-0.5">{{ $settings['school_address'] }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-white/40 text-[10px] uppercase tracking-widest">Admit Card</p>
                            <h2 class="font-display text-lg font-bold mt-0.5">{{ $exam->exam_name ?? $exam->name ?? 'Examination' }}</h2>
                            <p class="text-white/50 text-xs mt-1">Academic Year {{ date('Y') }}/{{ date('y', strtotime('+1 year')) }}</p>
                        </div>
                    </div>

                    <div class="p-8">
                        {{-- Student details row --}}
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8 pb-6 border-b border-gray-100">
                            <div><p class="text-xs text-gray-400 uppercase tracking-wide">Name</p><p class="font-semibold text-navy text-sm mt-0.5">{{ $student->name }} {{ $student->last_name }}</p></div>
                            <div><p class="text-xs text-gray-400 uppercase tracking-wide">Roll No.</p><p class="font-semibold text-navy text-sm mt-0.5">{{ $student->roll_number }}</p></div>
                            <div><p class="text-xs text-gray-400 uppercase tracking-wide">Class / Section</p><p class="font-semibold text-navy text-sm mt-0.5">{{ $student->myClass?->name }} / {{ $student->mySection?->name ?? '—' }}</p></div>
                            <div><p class="text-xs text-gray-400 uppercase tracking-wide">Exam</p><p class="font-semibold text-navy text-sm mt-0.5">{{ $exam->exam_name ?? $exam->name }}</p></div>
                        </div>

                        {{-- Schedule Table --}}
                        <h4 class="font-semibold text-navy mb-3">Examination Schedule</h4>
                        <div class="overflow-x-auto rounded-xl border border-gray-100">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Subject</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Date</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Time</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Room</th>
                                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide">Full Marks</th>
                                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide">Pass Marks</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    @foreach ($schedule as $row)
                                    <tr class="hover:bg-gray-50/50">
                                        <td class="px-4 py-3 font-medium text-navy">{{ $row->subject_name }}</td>
                                        <td class="px-4 py-3 text-gray-600">{{ \Carbon\Carbon::parse($row->exam_date)->format('D, d M Y') }}</td>
                                        <td class="px-4 py-3 text-gray-600">{{ $row->start_time }} – {{ $row->end_time }}</td>
                                        <td class="px-4 py-3 text-gray-600">{{ $row->room_number ?? '—' }}</td>
                                        <td class="px-4 py-3 text-right text-gray-600">{{ $row->full_mark }}</td>
                                        <td class="px-4 py-3 text-right text-gray-600">{{ $row->passing_mark }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Instructions --}}
                        <div class="mt-6 p-4 bg-amber-50 border border-amber-100 rounded-xl text-xs text-amber-800">
                            <p class="font-semibold mb-1">📋 Instructions for Candidates</p>
                            <ul class="list-disc list-inside space-y-0.5 text-amber-700">
                                <li>Bring this admit card to the examination hall.</li>
                                <li>Carry a valid school ID card along with this admit card.</li>
                                <li>Mobile phones and electronic devices are not permitted.</li>
                                <li>Report to the examination hall 15 minutes before the exam.</li>
                            </ul>
                        </div>

                        {{-- Signature area --}}
                        <div class="mt-6 pt-4 border-t border-gray-100 flex justify-between text-xs text-gray-500">
                            <div class="text-center w-36">
                                <div class="border-t border-gray-400 mt-8 pt-1">Student Signature</div>
                            </div>
                            <div class="text-center w-36">
                                <div class="border-t border-gray-400 mt-8 pt-1">Invigilator Signature</div>
                            </div>
                            <div class="text-center w-36">
                                <div class="border-t border-gray-400 mt-8 pt-1">Principal Signature</div>
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end gap-3">
                            <button onclick="window.print()"
                                    class="inline-flex items-center gap-2 bg-navy text-white rounded-lg px-6 py-2.5 text-sm font-semibold hover:bg-navy/90 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                </svg>
                                Print Admit Card
                            </button>
                        </div>
                    </div>
                </div>
            @elseif (request('exam_id'))
                <div class="bg-amber-50 border border-amber-100 rounded-xl p-5 text-center text-amber-700 text-sm">
                    No schedule found for the selected exam. Please contact your school administration.
                </div>
            @endif
        @endif
    @endif

</div>

@endsection

@push('styles')
<style>
@media print {
    body > *:not(#admit-card-print) { display: none !important; }
    #admit-card-print { display: block !important; }
    .bg-navy { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
@endpush
