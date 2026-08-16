@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .ms-sheet {
        background:var(--as-card); border:1px solid var(--as-border); border-radius:10px;
        padding:22px 26px; margin-bottom:18px;
    }
    .ms-school { font-size:1.15rem; font-weight:800; letter-spacing:.02em; }
    .ms-title  { font-size:.8rem; color:var(--as-sub); text-transform:uppercase; letter-spacing:.08em; }
    .ms-student { font-size:.85rem; }
    .ms-student .lbl { color:var(--as-muted); font-size:.7rem; text-transform:uppercase; letter-spacing:.04em; }
    .ms-table th { font-size:.7rem; text-transform:uppercase; letter-spacing:.03em; color:var(--as-sub); background:var(--as-sunken); }
    .ms-table td, .ms-table th { padding:.4rem .55rem; }
    .ms-summary { background:var(--as-sunken); border-radius:8px; padding:.6rem .8rem; font-size:.82rem; }
    .ms-null { color:var(--as-faint); }
    .ms-sign { margin-top:34px; display:flex; justify-content:space-between; font-size:.75rem; color:var(--as-sub); }
    .ms-sign div { border-top:1px solid var(--as-faint); padding-top:.3rem; min-width:150px; text-align:center; }
    .ms-provisional {
        border:1px dashed var(--as-warn); background:var(--as-warn-bg); color:var(--as-warn);
        border-radius:8px; padding:.5rem .8rem; font-size:.78rem; margin-bottom:14px;
    }
    .ms-issued { font-size:.68rem; color:var(--as-muted); }

    @media print {
        .no-print, .app-header, .app-sidebar, .app-footer { display:none !important; }
        .app-main, .app-content, .content-wrapper { margin:0 !important; padding:0 !important; }
        .ms-sheet { border:none; page-break-after: always; padding:0; }
        .ms-sheet:last-child { page-break-after: auto; }
        body { background:var(--as-card); }
    }
</style>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <h5 class="mb-0 fw-bold">Marksheet</h5>
            <small class="text-muted">
                {{ $assessment->name }} &middot; {{ $rows->count() }} sheet(s)
            </small>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm btn-primary">Print</button>
            <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">Back</a>
        </div>
    </div>

    {{-- A preview built from live tables is NOT a published result. Say so
         plainly, so nobody hands a provisional sheet to a parent. --}}
    @unless ($sheet['final'])
        <div class="ms-provisional no-print">
            <strong>Provisional.</strong> These results have not been published yet, so this sheet is a preview
            built from current data and may still change. Publish the assessment to issue final marksheets.
        </div>
    @endunless

    @foreach ($rows as $row)
        @php $student = $row['student']; @endphp
        <div class="ms-sheet">

            <div class="text-center mb-3">
                <div class="ms-school">{{ $schoolName }}</div>
                <div class="ms-title">{{ $assessment->name }}</div>
                @if ($sheet['final'])
                    <div class="ms-issued">
                        Result version {{ $sheet['version'] }}
                        @if ($sheet['issued_at']) &middot; issued {{ $sheet['issued_at'] }} @endif
                    </div>
                @endif
            </div>

            <div class="row ms-student mb-3">
                <div class="col-6">
                    <div class="lbl">Student</div>
                    <div class="fw-semibold">{{ trim($student->name.' '.($student->last_name ?? '')) }}</div>
                </div>
                <div class="col-3">
                    <div class="lbl">Roll</div>
                    <div>{{ $student->roll_number ?? '—' }}</div>
                </div>
                <div class="col-3">
                    <div class="lbl">Admission no.</div>
                    <div>{{ $student->admission_number ?? '—' }}</div>
                </div>
            </div>

            <table class="table table-sm table-bordered ms-table mb-3">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th class="text-end">Full marks</th>
                        <th class="text-end">Obtained</th>
                        <th class="text-end">%</th>
                        <th>Grade</th>
                        <th class="text-end">Grade point</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($row['subjects'] as $subject)
                    <tr>
                        <td>
                            {{ $subject['name'] }}
                            @if (($subject['status'] ?? '') !== 'entered')
                                <span class="text-muted small">({{ ucfirst($subject['status'] ?? '') }})</span>
                            @endif
                        </td>
                        <td class="text-end">{{ rtrim(rtrim(number_format((float) ($subject['full_marks'] ?? 0), 2), '0'), '.') }}</td>
                        <td class="text-end">
                            @if ($subject['obtained'] !== null)
                                {{ rtrim(rtrim(number_format((float) $subject['obtained'], 2), '0'), '.') }}
                            @else
                                <span class="ms-null">—</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($subject['percentage'] !== null) {{ $subject['percentage'] }} @else <span class="ms-null">—</span> @endif
                        </td>
                        <td>{{ $subject['grade'] ?? '—' }}</td>
                        <td class="text-end">
                            @if ($subject['grade_point'] !== null) {{ $subject['grade_point'] }} @else <span class="ms-null">—</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">No subject results.</td></tr>
                @endforelse
                </tbody>
            </table>

            <div class="row g-2">
                <div class="col-md-3">
                    <div class="ms-summary">
                        <div class="text-muted small">Total</div>
                        <div class="fw-bold">
                            {{ rtrim(rtrim(number_format((float) ($row['total_obtained'] ?? 0), 2), '0'), '.') }}
                            / {{ rtrim(rtrim(number_format((float) ($row['total_full_marks'] ?? 0), 2), '0'), '.') }}
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="ms-summary">
                        <div class="text-muted small">Percentage</div>
                        <div class="fw-bold">
                            @if ($row['percentage'] !== null) {{ $row['percentage'] }}% @else <span class="ms-null">—</span> @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="ms-summary">
                        <div class="text-muted small">Grade</div>
                        <div class="fw-bold">{{ $row['grade'] ?? '—' }}</div>
                    </div>
                </div>
                {{-- GPA and rank only appear when the school actually uses them.
                     A blank column would imply a value of zero. --}}
                @if ($row['gpa'] !== null)
                    <div class="col-md-2">
                        <div class="ms-summary">
                            <div class="text-muted small">GPA</div>
                            <div class="fw-bold">{{ $row['gpa'] }}</div>
                        </div>
                    </div>
                @endif
                @if ($row['rank'] !== null)
                    <div class="col-md-2">
                        <div class="ms-summary">
                            <div class="text-muted small">Rank</div>
                            <div class="fw-bold">{{ $row['rank'] }}</div>
                        </div>
                    </div>
                @endif
                @if ($row['is_pass'] !== null)
                    <div class="col-md-2">
                        <div class="ms-summary">
                            <div class="text-muted small">Result</div>
                            <div class="fw-bold {{ $row['is_pass'] ? 'text-success' : 'text-danger' }}">
                                {{ $row['is_pass'] ? 'PASS' : 'FAIL' }}
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="ms-sign">
                <div>Class Teacher</div>
                <div>Exam Coordinator</div>
                <div>Principal</div>
            </div>
        </div>
    @endforeach
</div>
@endsection
