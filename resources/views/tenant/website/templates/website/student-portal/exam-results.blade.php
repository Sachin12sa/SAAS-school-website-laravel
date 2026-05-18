@extends('tenant.website.templates.website.layouts.app')
@section('title', 'Exam Results')

@section('content')

@php
    $opt       = $sections['options'] ?? [];
    $pageTitle = $opt['page_title'] ?? 'Exam Results';
    $bannerPhoto = !empty($opt['banner_photo']) ? url(Storage::url($opt['banner_photo'])) : null;
@endphp

{{-- Banner --}}
<div class="bg-navy py-14 px-6" @if($bannerPhoto) style="background-image:url('{{ $bannerPhoto }}');background-size:cover;background-position:center;" @endif>
    <div class="max-w-7xl mx-auto" @if($bannerPhoto) style="background:rgba(7,23,46,0.72);padding:2rem;border-radius:.75rem;" @endif>
        <h1 class="font-display text-4xl md:text-5xl font-bold text-white">{{ $pageTitle }}</h1>
        <p class="text-white/60 mt-2 text-sm">Look up your exam results by entering your roll number.</p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-6 py-14">

    {{-- Search Form --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 mb-10">
        <h2 class="font-display text-xl font-semibold text-navy mb-6">Find Your Results</h2>
        <form method="GET" action="{{ route('exam-results') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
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
                <p class="text-sm">No student with roll number <strong>{{ request('roll_number') }}</strong> found in the selected class.</p>
            </div>
        @else

            {{-- Student Info --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6 flex items-center gap-5">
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
                        {{ $student->myClass?->name }} / {{ $student->mySection?->name ?? 'No Section' }}
                    </p>
                </div>
            </div>

            @if ($results->count())
                {{-- Exam Selector --}}
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
                    <h4 class="font-semibold text-navy mb-4">Select Exam to View Details</h4>
                    <form method="GET" action="{{ route('exam-results') }}" class="flex gap-3 flex-wrap">
                        <input type="hidden" name="roll_number" value="{{ request('roll_number') }}">
                        <input type="hidden" name="class_id"    value="{{ request('class_id') }}">
                        <select name="exam_id" class="border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy/20 focus:border-navy transition min-w-[200px]">
                            <option value="">All Exams</option>
                            @foreach ($results as $r)
                                <option value="{{ $r->exam_id }}" {{ request('exam_id') == $r->exam_id ? 'selected' : '' }}>{{ $r->exam_name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="bg-gold text-navy rounded-lg px-5 py-2.5 text-sm font-semibold hover:bg-gold/90 transition">
                            View Result
                        </button>
                    </form>
                </div>

                {{-- Detailed Subject Results --}}
                @if ($exam && $subjects->count())
                    @php
                        $totalFull    = $subjects->sum(fn($s) => $s->full_mark ?? 100);
                        $totalObtained = $subjects->sum(fn($s) => ($s->class_work ?? 0) + ($s->home_work ?? 0) + ($s->test_work ?? 0) + ($s->exam ?? 0));
                        $percentage   = $totalFull > 0 ? round(($totalObtained / $totalFull) * 100, 1) : 0;
                    @endphp

                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="bg-navy text-white px-8 py-5 flex items-center justify-between">
                            <h3 class="font-display font-bold text-lg">{{ $exam->exam_name ?? $exam->name }}</h3>
                            <div class="text-right">
                                <p class="text-white/60 text-xs">Overall Score</p>
                                <p class="text-2xl font-bold">{{ $percentage }}%</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 border-b border-gray-100">
                                    <tr>
                                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Subject</th>
                                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide">Class Work</th>
                                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide">Home Work</th>
                                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide">Test</th>
                                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide">Exam</th>
                                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide">Total</th>
                                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide">Result</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    @foreach ($subjects as $sub)
                                    @php
                                        $obtained = ($sub->class_work ?? 0) + ($sub->home_work ?? 0) + ($sub->test_work ?? 0) + ($sub->exam ?? 0);
                                        $pass     = $sub->passing_mark ?? 40;
                                        $passed   = $obtained >= $pass;
                                    @endphp
                                    <tr class="hover:bg-gray-50/50">
                                        <td class="px-5 py-3 font-medium text-navy">{{ $sub->subject_name }}</td>
                                        <td class="px-5 py-3 text-center text-gray-600">{{ $sub->class_work ?? '—' }}</td>
                                        <td class="px-5 py-3 text-center text-gray-600">{{ $sub->home_work ?? '—' }}</td>
                                        <td class="px-5 py-3 text-center text-gray-600">{{ $sub->test_work ?? '—' }}</td>
                                        <td class="px-5 py-3 text-center text-gray-600">{{ $sub->exam ?? '—' }}</td>
                                        <td class="px-5 py-3 text-right font-semibold text-navy">{{ $obtained }}</td>
                                        <td class="px-5 py-3 text-right">
                                            @if ($passed)
                                                <span class="inline-block bg-green-100 text-green-700 text-xs font-semibold px-2.5 py-0.5 rounded-full">Pass</span>
                                            @else
                                                <span class="inline-block bg-red-100 text-red-600 text-xs font-semibold px-2.5 py-0.5 rounded-full">Fail</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 border-t border-gray-100">
                                    <tr>
                                        <td colspan="5" class="px-5 py-3 font-semibold text-navy">Grand Total</td>
                                        <td class="px-5 py-3 text-right font-bold text-navy">{{ $totalObtained }} / {{ $totalFull }}</td>
                                        <td class="px-5 py-3 text-right">
                                            <span class="text-sm font-bold text-navy">{{ $percentage }}%</span>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="px-8 py-4 flex justify-end">
                            <button onclick="window.print()"
                                    class="inline-flex items-center gap-2 bg-navy text-white rounded-lg px-6 py-2.5 text-sm font-semibold hover:bg-navy/90 transition">
                                🖨 Print Result
                            </button>
                        </div>
                    </div>
                @elseif (!request('exam_id'))
                    {{-- Exam summary list --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($results as $r)
                        <div class="bg-white rounded-xl border border-gray-100 p-5 hover:shadow-md transition">
                            <p class="font-display font-semibold text-navy">{{ $r->exam_name }}</p>
                            <p class="text-xs text-gray-400 mt-1">Click "View Result" above to see details</p>
                        </div>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="bg-amber-50 border border-amber-100 rounded-xl p-5 text-center text-amber-700 text-sm">
                    No exam results published yet for this student.
                </div>
            @endif
        @endif
    @endif

</div>

@endsection
