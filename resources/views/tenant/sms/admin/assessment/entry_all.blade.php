@extends('tenant.sms.layouts.app')
@php $header_title = 'Marks Register'; @endphp

@section('style')
<style>
    .me-table { font-size:.82rem; }
    .me-table thead th { position:sticky; top:0; z-index:5; background:#f8fafc;
                         font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; }
    .me-table thead th.me-stick { z-index:6; }
    .me-table td.me-stick, .me-table th.me-stick { position:sticky; left:0; background:#fff;
                                                   border-right:1px solid #e2e8f0; }
    .me-table td, .me-table th { padding:.4rem .5rem; vertical-align:middle; }
    .me-chip { display:inline-flex; align-items:center; gap:.2rem; font-size:.6rem; font-weight:600;
               padding:.1rem .4rem; border-radius:5px; margin:.1rem .1rem 0 0; }
    .me-chip-theory   { background:#eff6ff; color:#1d4ed8; }
    .me-chip-internal { background:#fffbeb; color:#b45309; }
    .me-cell { width:64px; text-align:center; }
    .me-meta { font-size:.7rem; color:#94a3b8; }
    .me-sumcol { min-width:110px; background:#f8fafc; }
    .me-sum { font-weight:700; }
    html.dark .me-table thead th, html.dark .me-table thead th.me-stick,
    html.dark .me-table td.me-stick, html.dark .me-sumcol { background:#16263b; color:rgba(255,255,255,.78); }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold">Marks Register</h4>
                        <span class="text-muted small">{{ $assessment->name }} — every subject, one row per student</span>
                    </div>
                </div>
                <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back
                </a>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

            @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
            @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

            {{-- (1) Selector — V1's shape. --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
                    <i class="bi bi-funnel-fill text-primary"></i>
                    <h6 class="mb-0 fw-semibold">Search Marks Register</h6>
                </div>
                <div class="card-body bg-light bg-opacity-50">
                    <form method="GET" class="row g-3 align-items-end">
                        <input type="hidden" name="all" value="1">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">
                                <i class="bi bi-diagram-3 me-1" style="color:#7c3aed;"></i>Section
                                <span class="text-muted" style="font-size:.7rem;">(optional)</span>
                            </label>
                            <select name="section" class="form-select" onchange="this.form.submit()">
                                <option value="">— All Sections —</option>
                                @foreach ($sections as $s)
                                    <option value="{{ $s->id }}" @selected((int) $sectionId === (int) $s->id)>Section {{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small text-secondary">
                                <i class="bi bi-view-list me-1"></i>Layout
                            </label>
                            <a href="{{ route('admin.assessment.entry', $assessment->id) }}"
                               class="btn btn-outline-secondary w-100">One subject at a time</a>
                        </div>
                        <div class="col-md-4 me-meta">
                            A blank cell stays "not entered" — it never becomes a zero.
                            An over-maximum mark is refused on its own cell.
                        </div>
                    </form>
                </div>
            </div>

            @if ($locked)
                <div class="alert alert-warning py-2">
                    @if ($assessment->entryIsLocked())
                        <i class="bi bi-lock-fill me-1"></i>
                        Mark entry was closed by the school. An administrator can reopen it from the
                        assessment page.
                    @else
                        Entry is closed — these results have been verified. Changing a mark now needs
                        an authorised correction.
                    @endif
                </div>
            @endif

            @if ($splitSubjects->isNotEmpty())
                <div class="alert alert-light border py-2 px-3" style="font-size:.8rem">
                    <strong>{{ $splitSubjects->count() }} subject(s) have more than two components</strong>
                    and are entered on their own grid:
                    @foreach ($splitSubjects as $s)
                        <a href="{{ route('admin.assessment.entry', $assessment->id) }}?subject={{ $s->id }}"
                           class="text-decoration-none">{{ $s->subject->name ?? ('Subject #'.$s->subject_id) }}</a>{{ ! $loop->last ? ' · ' : '' }}
                    @endforeach
                </div>
            @endif

            @if ($students->isEmpty())
                <div class="card border-0 shadow-sm"><div class="card-body text-center py-5 text-muted">
                    No students in this assessment's classes.
                </div></div>
            @elseif ($subjects->isEmpty())
                <div class="card border-0 shadow-sm"><div class="card-body text-center py-5 text-muted">
                    No subjects to show here.
                </div></div>
            @else
                <form method="POST" action="{{ route('admin.assessment.entry.store-all', $assessment->id) }}">
                    @csrf
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive" style="max-height:70vh">
                            <table class="table table-bordered table-hover me-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3 me-stick" style="min-width:180px;">Student</th>
                                        @foreach ($subjects as $subject)
                                            @php
                                                $theory    = $subject->components->firstWhere('component_type', 'theory');
                                                $practical = $subject->components->firstWhere('component_type', 'practical');
                                                $n = fn ($v) => $v === null ? null : rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
                                            @endphp
                                            <th class="text-center" style="min-width:{{ $practical ? 190 : 130 }}px;">
                                                <div class="fw-semibold text-dark small">{{ $subject->subject->name ?? ('Subject #'.$subject->subject_id) }}</div>
                                                <div>
                                                    @if ($theory)
                                                        <span class="me-chip me-chip-theory">
                                                            <i class="bi bi-book"></i>Theory {{ $n($theory->full_marks) }}
                                                            @if ($theory->pass_marks !== null)<small>pass {{ $n($theory->pass_marks) }}</small>@endif
                                                        </span>
                                                    @endif
                                                    @if ($practical)
                                                        <span class="me-chip me-chip-internal">
                                                            <i class="bi bi-eyedropper"></i>Internal {{ $n($practical->full_marks) }}
                                                            @if ($practical->pass_marks !== null)<small>pass {{ $n($practical->pass_marks) }}</small>@endif
                                                        </span>
                                                    @endif
                                                    @if (! $theory && ! $practical)
                                                        <span class="me-chip me-chip-theory">
                                                            <i class="bi bi-book"></i>{{ $n($subject->effectiveFullMarks()) }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </th>
                                        @endforeach
                                        <th class="text-center me-sumcol">Summary</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($students as $student)
                                        <tr data-row>
                                            <td class="ps-3 me-stick">
                                                <div class="fw-semibold">{{ trim($student->name.' '.$student->last_name) }}</div>
                                                <div class="me-meta">
                                                    @if ($student->roll_number) Roll {{ $student->roll_number }} @endif
                                                    @if ($student->admission_number) &middot; {{ $student->admission_number }} @endif
                                                </div>
                                            </td>

                                            @foreach ($subjects as $subject)
                                                @php
                                                    $theory    = $subject->components->firstWhere('component_type', 'theory');
                                                    $practical = $subject->components->firstWhere('component_type', 'practical');
                                                    $rows      = $existing[$student->id][$subject->id] ?? collect();
                                                    $entryFor  = fn ($componentId) => $rows->first(
                                                        fn ($r) => (int) ($r->assessment_component_id ?? 0) === (int) $componentId
                                                    );
                                                    $val = fn ($e) => $e && $e->obtained !== null
                                                        ? rtrim(rtrim(number_format((float) $e->obtained, 2), '0'), '.') : '';
                                                    $any = $rows->first();
                                                @endphp
                                                <td class="text-center">
                                                    <div class="d-flex gap-1 justify-content-center">
                                                        @if ($theory)
                                                            <input type="number" step="0.01" min="0" class="form-control form-control-sm me-cell mk"
                                                                   name="cells[{{ $student->id }}][{{ $subject->id }}][c{{ $theory->id }}]"
                                                                   value="{{ $val($entryFor($theory->id)) }}"
                                                                   title="Theory" {{ $locked || ! $canEnter ? 'disabled' : '' }}>
                                                        @endif
                                                        @if ($practical)
                                                            <input type="number" step="0.01" min="0" class="form-control form-control-sm me-cell mk"
                                                                   name="cells[{{ $student->id }}][{{ $subject->id }}][c{{ $practical->id }}]"
                                                                   value="{{ $val($entryFor($practical->id)) }}"
                                                                   title="Internal / Practical" {{ $locked || ! $canEnter ? 'disabled' : '' }}>
                                                        @endif
                                                        @if (! $theory && ! $practical)
                                                            <input type="number" step="0.01" min="0" class="form-control form-control-sm me-cell mk"
                                                                   name="cells[{{ $student->id }}][{{ $subject->id }}][value]"
                                                                   value="{{ $val($entryFor(0)) }}"
                                                                   {{ $locked || ! $canEnter ? 'disabled' : '' }}>
                                                        @endif
                                                    </div>
                                                    {{-- Absent and exempt are statuses, not marks. Recording
                                                         either as a zero is the mistake the whole entry model
                                                         exists to prevent. --}}
                                                    <select name="cells[{{ $student->id }}][{{ $subject->id }}][status]"
                                                            class="form-select form-select-sm mt-1 mx-auto"
                                                            style="font-size:.64rem;width:{{ $practical ? 130 : 64 }}px"
                                                            {{ $locked || ! $canEnter ? 'disabled' : '' }}>
                                                        @foreach ($statuses as $value => $label)
                                                            <option value="{{ $value }}" @selected($any && $any->status->value === $value)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                            @endforeach

                                            <td class="text-center me-sumcol">
                                                <span class="me-sum" data-total>—</span>
                                                <div class="me-meta">total</div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($canEnter && ! $locked)
                            <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="me-meta">
                                    One bad cell is refused on its own; the rest of the register still saves.
                                </div>
                                <button class="btn btn-primary fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i>Submit all marks
                                </button>
                            </div>
                        @endif
                    </div>
                </form>
            @endif

        </div>
    </div>
</main>
@endsection

@section('script')
<script>
// Live row total, the way V1 showed one. Purely informational — the official
// figure comes from the calculation engine, never from this.
function recalcRow(row) {
    let sum = 0, any = false;
    row.querySelectorAll('.mk').forEach(i => {
        if (i.value !== '') { sum += parseFloat(i.value || 0); any = true; }
    });
    const cell = row.querySelector('[data-total]');
    if (cell) { cell.textContent = any ? String(+sum.toFixed(2)) : '—'; }
}

document.addEventListener('input', e => {
    if (e.target.classList.contains('mk')) { recalcRow(e.target.closest('[data-row]')); }
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-row]').forEach(recalcRow);
});
</script>
@endsection
