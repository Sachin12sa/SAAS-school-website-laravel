@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .lg-grid { min-width: 760px; border-collapse: separate; border-spacing: 0; }
    .lg-grid thead th { position: sticky; top: 0; background:var(--as-sunken); z-index: 5;
        font-size:.68rem; text-transform:uppercase; letter-spacing:.03em; color:var(--as-sub); }
    .lg-grid th.stick, .lg-grid td.stick { position: sticky; left: 0; background:var(--as-card);
        z-index: 4; box-shadow: 1px 0 0 rgba(0,0,0,.06); min-width: 180px; }
    .lg-grid thead th.stick { z-index: 6; background:var(--as-sunken); }
    .lg-cell { text-align: right; white-space: nowrap; }
    .lg-grade { font-size:.66rem; color:var(--as-sub); }
    .lg-fail  { color:var(--as-fail); font-weight:700; }
    .lg-null  { color:var(--as-faint); }
    .lg-meta  { font-size:.7rem; color:var(--as-muted); }
    @media print {
        .no-print, .app-header, .app-sidebar, .app-footer { display:none !important; }
        body { background:var(--as-card); }
    }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
        <div>
            <h5 class="mb-0 fw-bold">Detail Ledger</h5>
            <div class="lg-meta">{{ $assessment->name }} &middot; {{ $rows->count() }} student(s) &middot; status {{ $assessment->status->label() }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.assessment.ledger.analysis', ['assessment' => $assessment->id, 'class' => $classId]) }}"
               class="btn btn-sm btn-outline-primary">Result Analysis</a>
            {{-- Exports the class on screen, not the whole exam. --}}
            <a href="{{ route('admin.assessment.ledger.export', ['assessment' => $assessment->id, 'class' => $classId]) }}"
               class="btn btn-sm btn-outline-success">
                <i class="bi bi-download me-1"></i>Export CSV
            </a>
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">Print</button>
            <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">Back</a>
        </div>
    </div>


    {{-- A ledger is read one class at a time. Subjects belong to a class, so a
         six-class exam without this renders every class's papers as columns
         with each row filling only its own. Hidden for a single-class exam:
         asking a question with one answer is not a filter. --}}
    @if ($classes->count() > 1)
        <form method="GET" class="d-flex align-items-end gap-2 mb-3 no-print">
            <div>
                <label class="form-label small fw-semibold text-secondary mb-1">
                    <i class="bi bi-building me-1"></i>Class
                </label>
                <select name="class" class="form-select form-select-sm" style="min-width:200px"
                        onchange="this.form.submit()">
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((int) $classId === (int) $class->id)>
                            {{ $class->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm lg-grid mb-0">
                <thead>
                    <tr>
                        <th class="stick">Student</th>
                        @foreach ($subjects as $subject)
                            <th class="lg-cell">
                                {{ $subject->subject->name ?? ('Subject #'.$subject->subject_id) }}
                                <div class="lg-meta">/ {{ rtrim(rtrim(number_format($subject->effectiveFullMarks(), 2), '0'), '.') }}</div>
                            </th>
                        @endforeach
                        <th class="lg-cell">Total</th>
                        <th class="lg-cell">%</th>
                        <th>Grade</th>
                        <th class="lg-cell">GPA</th>
                        <th class="lg-cell">Rank</th>
                        <th>Result</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    @php $overall = $row['overall']; @endphp
                    <tr>
                        <td class="stick">
                            {{ trim(($row['student']->name ?? 'Student').' '.($row['student']->last_name ?? '')) }}
                            <div class="lg-meta">Roll {{ $row['student']->roll_number ?? '—' }}</div>
                        </td>
                        @foreach ($subjects as $subject)
                            @php $cell = $row['subjects'][$subject->id] ?? null; @endphp
                            <td class="lg-cell">
                                @if ($cell === null || $cell->status !== 'entered')
                                    <span class="lg-null">{{ $cell ? strtoupper(substr($cell->status, 0, 3)) : '—' }}</span>
                                @else
                                    <span class="{{ $cell->is_pass === false ? 'lg-fail' : '' }}">
                                        {{ rtrim(rtrim(number_format((float) $cell->obtained, 2), '0'), '.') }}
                                    </span>
                                    <div class="lg-grade">{{ $cell->grade ?? '' }}</div>
                                @endif
                            </td>
                        @endforeach
                        <td class="lg-cell fw-semibold">{{ rtrim(rtrim(number_format((float) $overall->total_obtained, 2), '0'), '.') }}</td>
                        <td class="lg-cell">@if ($overall->percentage !== null){{ $overall->percentage }}@else<span class="lg-null">—</span>@endif</td>
                        <td>{{ $overall->grade ?? '—' }}</td>
                        <td class="lg-cell">@if ($overall->gpa !== null){{ $overall->gpa }}@else<span class="lg-null">—</span>@endif</td>
                        <td class="lg-cell">{{ $overall->rank ?? '—' }}</td>
                        <td>
                            @if ($overall->is_pass === null)
                                <span class="lg-null small">—</span>
                            @elseif ($overall->is_pass)
                                <span class="text-success small fw-semibold">Pass</span>
                            @else
                                <span class="lg-fail small">Fail</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ 7 + $subjects->count() }}" class="text-center text-muted py-4">No results yet — calculate the assessment first.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
