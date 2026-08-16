@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .hb-card { border:1px solid var(--as-border); border-radius:10px; background:var(--as-card); }
    .hb-head { padding:.55rem .9rem; border-bottom:1px solid var(--as-border-soft); font-size:.78rem;
               font-weight:700; letter-spacing:.02em; text-transform:uppercase; color:var(--as-sub); }
    .hb-row  { font-size:.83rem; padding:.5rem .9rem; border-bottom:1px solid var(--as-sunken); }
    .hb-row:last-child { border-bottom:0; }
    .hb-meta { font-size:.7rem; color:var(--as-muted); }
    .hb-empty { font-size:.8rem; color:var(--as-muted); padding:1.25rem; text-align:center; }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center mb-4">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:46px;height:46px;font-size:1.4rem;">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-semibold vs-page-title">Reports</h4>
                            <span class="text-muted small">Marksheets from published results, and a student&#39;s full transcript</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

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
                                {{ $a->typeLabel() }}
                                @if ($a->published_at) &middot; published {{ bs_date($a->published_at, 'd M Y') }} @endif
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
    </div>
</main>
@endsection
