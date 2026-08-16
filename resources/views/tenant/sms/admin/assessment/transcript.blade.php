@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .tr-meta { font-size:.72rem; color:var(--as-muted); }
    .tr-row { font-size:.84rem; }
    .tr-sup { opacity:.6; }
    .tr-badge { font-size:.6rem; font-weight:700; padding:.08rem .4rem; border-radius:999px; }
    .tr-superseded { background:var(--as-border-soft); color:var(--as-sub); }
    .tr-retake { background:var(--as-warn-bg); color:var(--as-warn); }
    .tr-null { color:var(--as-faint); }
    @media print {
        .no-print, .app-header, .app-sidebar, .app-footer { display:none !important; }
        body { background:var(--as-card); }
    }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h5 class="mb-0 fw-bold">Transcript</h5>
        <button onclick="window.print()" class="btn btn-sm btn-primary">Print</button>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="text-center mb-3">
                <div class="fw-bold" style="font-size:1.1rem">{{ $schoolName }}</div>
                <div class="tr-meta text-uppercase">Academic Transcript</div>
            </div>

            <div class="row tr-row mb-3">
                <div class="col-6">
                    <div class="tr-meta">Student</div>
                    <div class="fw-semibold">{{ trim($student->name.' '.($student->last_name ?? '')) }}</div>
                </div>
                <div class="col-3">
                    <div class="tr-meta">Admission no.</div>
                    <div>{{ $student->admission_number ?? '—' }}</div>
                </div>
                <div class="col-3">
                    <div class="tr-meta">Assessments</div>
                    <div>{{ $summary['assessments'] }}</div>
                </div>
            </div>

            <div class="row g-2 tr-row">
                <div class="col-md-4">
                    <div class="border rounded p-2">
                        <div class="tr-meta">Average</div>
                        <div class="fw-bold">
                            @if ($summary['average'] !== null) {{ $summary['average'] }}% @else <span class="tr-null">—</span> @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-2">
                        <div class="tr-meta">Best result</div>
                        <div class="fw-bold">
                            @if ($summary['best'] !== null) {{ $summary['best'] }}% @else <span class="tr-null">—</span> @endif
                        </div>
                    </div>
                </div>
                @if ($summary['gpa'] !== null)
                    <div class="col-md-4">
                        <div class="border rounded p-2">
                            <div class="tr-meta">Average GPA</div>
                            <div class="fw-bold">{{ $summary['gpa'] }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @forelse ($rows as $row)
        <div class="card mb-2 {{ $row['superseded'] ? 'tr-sup' : '' }}">
            <div class="card-body py-2">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="fw-semibold">{{ $row['assessment']->name ?? '—' }}</span>
                        @if ($row['superseded'])
                            <span class="tr-badge tr-superseded">SUPERSEDED</span>
                        @endif
                        @if ($row['is_retake'])
                            <span class="tr-badge tr-retake">{{ strtoupper($row['retake_kind'] ?? 'RETAKE') }}</span>
                        @endif
                        <div class="tr-meta">
                            {{ $row['assessment']->type->label() ?? '' }}
                            @if ($row['assessment']?->term) &middot; {{ $row['assessment']->term->name }} @endif
                        </div>
                    </div>
                    <div class="text-end tr-row">
                        <div class="fw-bold">
                            @if ($row['result']->percentage !== null) {{ $row['result']->percentage }}% @else <span class="tr-null">—</span> @endif
                            <span class="tr-meta">{{ $row['result']->grade }}</span>
                        </div>
                        @if ($row['result']->gpa !== null)
                            <div class="tr-meta">GPA {{ $row['result']->gpa }}</div>
                        @endif
                        @if ($row['result']->is_pass !== null)
                            <div class="tr-meta {{ $row['result']->is_pass ? 'text-success' : 'text-danger' }}">
                                {{ $row['result']->is_pass ? 'Pass' : 'Fail' }}
                            </div>
                        @endif
                    </div>
                </div>

                @if ($row['subjects']->isNotEmpty())
                    <div class="tr-meta mt-1">
                        {{ $row['subjects']->map(fn ($s) => $s['name'].' '.($s['grade'] ?? '—'))->implode(' · ') }}
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="card"><div class="card-body text-center text-muted py-4">
            No published results yet for this student.
        </div></div>
    @endforelse
</div>
@endsection
