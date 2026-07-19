@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .cmp-delta { font-weight: 800; font-size: .78rem; }
    .cmp-delta.up { color: #16a34a; } .cmp-delta.down { color: #dc2626; } .cmp-delta.flat { color: #94a3b8; }
    .cmp-exam-head { font-size: .68rem; }
    .cmp-cell { text-align: center; font-variant-numeric: tabular-nums; }
    .cmp-cell .p { font-weight: 700; display: block; }
    .cmp-cell .g { font-size: .64rem; color: #64748b; font-weight: 700; }
    @media print { .no-print, .app-sidebar, .app-header, .app-content-header { display: none !important; } .card { border: 0 !important; box-shadow: none !important; } }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid">
        <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-arrow-left-right text-danger me-2"></i>Comparative Ledger</h4>
        <p class="text-muted small mb-3 mt-1">The same class across two or more exams — who improved, who declined, subject by term.</p>
    </div></div>
    <div class="app-content"><div class="container-fluid"><x-alert />

        {{-- Filters: class + up to 4 exams --}}
        <div class="card border-0 shadow-sm mb-4 no-print"><div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Class</label>
                    <select name="class_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Select class…</option>
                        @foreach($getClass as $c)
                            <option value="{{ $c->id }}" @selected($classId == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Section</label>
                    <select name="section_id" class="form-select">
                        <option value="">All</option>
                        @foreach(($getClass->firstWhere('id', $classId)?->activeSections ?? []) as $sec)
                            <option value="{{ $sec->id }}" @selected($sectionId == $sec->id)>{{ $sec->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold text-secondary">Exams to compare (2–4, in order)</label>
                    <select name="exam_ids[]" class="form-select" multiple size="4">
                        @foreach($getExam as $e)
                            <option value="{{ $e->id }}" @selected($examIds->contains($e->id))>{{ $e->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Hold Ctrl/⌘ to pick multiple.</div>
                </div>
                <div class="col-md-2 d-grid gap-2">
                    <button class="btn btn-danger"><i class="bi bi-arrow-left-right me-1"></i>Compare</button>
                    @if($result)<button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>@endif
                </div>
            </form>
        </div></div>

        @if($result && $result['rows']->isNotEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <strong>{{ $result['rows']->count() }} students</strong>
                    <span class="text-muted small ms-2">{{ $result['exams']->pluck('name')->implode(' → ') }}</span>
                </div>
                <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                    <thead><tr class="table-light text-uppercase text-secondary small">
                        <th class="ps-4">Student</th>
                        @foreach($result['exams'] as $exam)
                            <th class="text-center cmp-exam-head">{{ \Illuminate\Support\Str::limit($exam->name, 18) }}<br><span class="text-muted">% · GPA · Rank</span></th>
                        @endforeach
                        <th class="text-center">Average</th>
                        <th class="text-center pe-4">Trend</th>
                    </tr></thead>
                    <tbody>
                    @foreach($result['rows'] as $row)
                        <tr>
                            <td class="ps-4">
                                <span class="fw-semibold small">{{ trim($row['student']->name . ' ' . ($row['student']->last_name ?? '')) }}</span>
                                <div class="text-muted" style="font-size:.66rem">Roll {{ $row['student']->roll_number ?? '—' }}</div>
                            </td>
                            @foreach($result['exams'] as $mi => $exam)
                                @php $e = $row['exams'][$mi] ?? null; @endphp
                                <td class="cmp-cell">
                                    @if($e && $e['pct'] !== null)
                                        <span class="p">{{ $e['pct'] }}%</span>
                                        <span class="g">{{ $e['grade'] }}{{ $e['gpa'] !== null ? ' · ' . number_format($e['gpa'], 2) : '' }}{{ $e['rank'] ? ' · #' . $e['rank'] : '' }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-center fw-bold">{{ $row['avg'] !== null ? $row['avg'] . '%' : '—' }}</td>
                            <td class="text-center pe-4">
                                @if($row['delta'] === null)
                                    <span class="cmp-delta flat">—</span>
                                @elseif($row['delta'] > 0)
                                    <span class="cmp-delta up"><i class="bi bi-arrow-up-right"></i> +{{ $row['delta'] }}%</span>
                                @elseif($row['delta'] < 0)
                                    <span class="cmp-delta down"><i class="bi bi-arrow-down-right"></i> {{ $row['delta'] }}%</span>
                                @else
                                    <span class="cmp-delta flat"><i class="bi bi-dash"></i> 0%</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            </div>
        @elseif($classId && $examIds->count() >= 2)
            <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>No results found for the selected exams and class.</div>
        @elseif($classId)
            <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Select at least two exams, then hit <strong>Compare</strong>.</div>
        @else
            <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Pick a class first.</div>
        @endif
    </div></div>
</main>
@endsection
