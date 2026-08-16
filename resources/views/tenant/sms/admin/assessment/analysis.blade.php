@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .an-stat { border:1px solid var(--as-border); border-radius:10px; padding:.7rem .9rem; background:var(--as-card); height:100%; }
    .an-stat .n { font-size:1.35rem; font-weight:800; }
    .an-stat .l { font-size:.68rem; text-transform:uppercase; letter-spacing:.05em; color:var(--as-muted); }
    .an-card .card-header { font-size:.78rem; font-weight:700; }
    .an-row { font-size:.82rem; }
    .an-meta { font-size:.7rem; color:var(--as-muted); }
    .an-bar { height:8px; background:var(--as-border-soft); border-radius:99px; overflow:hidden; }
    .an-bar span { display:block; height:100%; background:var(--as-info); }
    .an-null { color:var(--as-faint); }
    .an-fail { color:var(--as-fail); }
</style>
@endsection

@section('content')
@php $a = $analysis; @endphp
<div class="container-fluid">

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


    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Result Analysis</h5>
            <div class="an-meta">{{ $assessment->name }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.assessment.ledger', $assessment->id) }}" class="btn btn-sm btn-outline-primary">Detail Ledger</a>
            <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">Back</a>
        </div>
    </div>

    {{-- Headline. Pass rate appears ONLY when a pass rule produced judgements. --}}
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-2"><div class="an-stat"><div class="n">{{ $a['students'] }}</div><div class="l">Students</div></div></div>
        <div class="col-6 col-md-2">
            <div class="an-stat">
                <div class="n">@if ($a['average'] !== null){{ $a['average'] }}%@else<span class="an-null">—</span>@endif</div>
                <div class="l">Average</div>
            </div>
        </div>
        @if ($a['pass_rate'] !== null)
            <div class="col-6 col-md-2"><div class="an-stat"><div class="n">{{ $a['pass_rate'] }}%</div><div class="l">Pass rate</div></div></div>
            <div class="col-6 col-md-2"><div class="an-stat"><div class="n {{ $a['failures']->count() ? 'an-fail' : '' }}">{{ $a['failures']->count() }}</div><div class="l">Failing</div></div></div>
        @endif
        @if ($a['gpa_average'] !== null)
            <div class="col-6 col-md-2"><div class="an-stat"><div class="n">{{ $a['gpa_average'] }}</div><div class="l">Avg GPA</div></div></div>
        @endif
        <div class="col-6 col-md-2"><div class="an-stat"><div class="n">{{ $a['absent'] }}</div><div class="l">Absent</div></div></div>
    </div>

    <div class="row g-3">
        {{-- Top 10 --}}
        <div class="col-lg-6">
            <div class="card an-card">
                <div class="card-header py-2">Top performers</div>
                <ul class="list-group list-group-flush">
                    @forelse ($a['top'] as $r)
                        <li class="list-group-item an-row d-flex justify-content-between">
                            <span>
                                <span class="text-muted me-2">{{ $r->rank ?? $loop->iteration }}</span>
                                {{ trim(($r->student->name ?? '').' '.($r->student->last_name ?? '')) }}
                            </span>
                            <span>
                                {{ $r->percentage !== null ? $r->percentage.'%' : '—' }}
                                <span class="an-meta">{{ $r->grade }}</span>
                            </span>
                        </li>
                    @empty
                        <li class="list-group-item an-meta">No results yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Failure list — names the subject, so remedial groups build themselves --}}
        <div class="col-lg-6">
            <div class="card an-card">
                <div class="card-header py-2">Failure list <span class="an-meta fw-normal">— by subject needing support</span></div>
                <ul class="list-group list-group-flush">
                    @forelse ($a['failures'] as $f)
                        <li class="list-group-item an-row">
                            <div class="d-flex justify-content-between">
                                <span>{{ trim(($f['student']->name ?? '').' '.($f['student']->last_name ?? '')) }}</span>
                                <span class="an-meta">{{ $f['result']->percentage !== null ? $f['result']->percentage.'%' : '' }}</span>
                            </div>
                            <div class="an-meta an-fail">{{ implode(' · ', $f['subjects']) ?: 'incomplete' }}</div>
                        </li>
                    @empty
                        <li class="list-group-item an-meta">
                            @if ($a['pass_rate'] === null)
                                This assessment has no pass/fail — there is no failure list.
                            @else
                                Nobody failed. 🎉
                            @endif
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Grade distribution --}}
        @if ($a['gradeDistribution']->isNotEmpty())
            <div class="col-lg-6">
                <div class="card an-card">
                    <div class="card-header py-2">Grade distribution</div>
                    <div class="card-body">
                        @php $max = max(1, $a['gradeDistribution']->max()); @endphp
                        @foreach ($a['gradeDistribution'] as $grade => $count)
                            <div class="d-flex align-items-center gap-2 mb-2 an-row">
                                <span style="width:36px" class="fw-semibold">{{ $grade }}</span>
                                <div class="an-bar flex-grow-1"><span style="width: {{ round($count / $max * 100) }}%"></span></div>
                                <span class="an-meta" style="width:30px; text-align:right">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- Per-subject statistics --}}
        <div class="col-lg-6">
            <div class="card an-card">
                <div class="card-header py-2">Subjects <span class="an-meta fw-normal">— where the class struggled</span></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 an-row">
                        <thead class="table-light">
                            <tr>
                                <th>Subject</th>
                                <th class="text-end">Avg %</th>
                                <th class="text-end">High</th>
                                <th class="text-end">Low</th>
                                <th class="text-end">Pass %</th>
                                <th class="text-end">Absent</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($a['subjectStats'] as $s)
                            <tr>
                                <td>{{ $s['name'] }}</td>
                                <td class="text-end">{{ $s['average'] ?? '—' }}</td>
                                <td class="text-end">{{ $s['highest'] ?? '—' }}</td>
                                <td class="text-end">{{ $s['lowest'] ?? '—' }}</td>
                                <td class="text-end">{{ $s['pass_rate'] !== null ? $s['pass_rate'] : '—' }}</td>
                                <td class="text-end">{{ $s['absent'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
