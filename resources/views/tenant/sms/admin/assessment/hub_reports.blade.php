@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .hb-card { border:1px solid #e2e8f0; border-radius:10px; background:#fff; }
    .hb-head { padding:.55rem .9rem; border-bottom:1px solid #f1f5f9; font-size:.78rem;
               font-weight:700; letter-spacing:.02em; text-transform:uppercase; color:#64748b; }
    .hb-row  { font-size:.83rem; padding:.5rem .9rem; border-bottom:1px solid #f8fafc; }
    .hb-row:last-child { border-bottom:0; }
    .hb-meta { font-size:.7rem; color:#94a3b8; }
    .hb-empty { font-size:.8rem; color:#94a3b8; padding:1.25rem; text-align:center; }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="mb-3">
        <h5 class="mb-0 fw-bold">Reports</h5>
        <small class="text-muted">Marksheets from published results, and a student's full transcript.</small>
    </div>

    {{-- The CDC evaluation reports. Same section as marksheets and
         transcripts, because to a school they are all "the report I print". --}}
    <div class="hb-card mb-3">
        <div class="hb-head d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="fw-semibold">Evaluation reports (CDC)</span>
                <div class="hb-meta">Annex 3 unit record and the Annex 4 progress report.</div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.cas.report.unit-sheet') }}" class="btn btn-sm btn-outline-primary py-0">Unit records</a>
                <a href="{{ route('admin.cas.report.progress') }}" class="btn btn-sm btn-outline-primary py-0">Progress reports</a>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Marksheets --}}
        <div class="col-lg-7">
            <div class="hb-card">
                <div class="hb-head">Marksheets — published assessments</div>
                @forelse ($published as $a)
                    <div class="hb-row d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <a href="{{ route('admin.assessment.show', $a->id) }}" class="text-decoration-none">{{ $a->name }}</a>
                            <div class="hb-meta">
                                {{ $a->type->label() }}
                                @if ($a->published_at) &middot; published {{ $a->published_at->format('d M Y') }} @endif
                            </div>
                        </div>
                        <div class="d-flex gap-1">
                            <a href="{{ route('admin.assessment.marksheet', $a->id) }}" class="btn btn-sm btn-outline-primary py-0">
                                Marksheets
                            </a>
                            <a href="{{ route('admin.assessment.report-card', $a->id) }}" target="_blank"
                               class="btn btn-sm btn-dark py-0">Report cards</a>
                        </div>
                    </div>
                @empty
                    {{-- Only published assessments appear: a marksheet printed
                         from an unreleased result would contradict what the
                         school has actually issued. --}}
                    <div class="hb-empty">
                        Nothing published yet. Marksheets appear here once results are released.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Transcript lookup --}}
        <div class="col-lg-5">
            <div class="hb-card">
                <div class="hb-head">Transcript — find a student</div>
                <div class="p-3">
                    <form method="GET" class="d-flex gap-2 mb-2">
                        <input type="text" name="student" value="{{ $search }}" class="form-control form-control-sm"
                               placeholder="Name, admission or roll number">
                        <button class="btn btn-sm btn-primary">Search</button>
                    </form>

                    @if ($search !== '')
                        @forelse ($matches as $student)
                            <div class="hb-row d-flex justify-content-between align-items-center gap-2 px-0">
                                <div>
                                    {{ trim($student->name.' '.$student->last_name) }}
                                    <div class="hb-meta">
                                        @if ($student->admission_number) Adm {{ $student->admission_number }} @endif
                                        @if ($student->roll_number) &middot; Roll {{ $student->roll_number }} @endif
                                    </div>
                                </div>
                                <a href="{{ route('admin.assessment.transcript', $student->id) }}"
                                   class="btn btn-sm btn-outline-primary py-0">Transcript</a>
                            </div>
                        @empty
                            <div class="hb-empty">No student matched “{{ $search }}”.</div>
                        @endforelse
                    @else
                        <div class="hb-meta">
                            A transcript shows one student's whole published record — including any
                            supplementary sitting, marked as such.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
