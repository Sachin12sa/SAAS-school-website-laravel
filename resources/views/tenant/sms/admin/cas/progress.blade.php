@extends('tenant.sms.layouts.app')

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid">
        <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-file-earmark-text text-danger me-2"></i>Progress Reports <small class="text-muted fs-6">(अनुसूची ४ — समग्र प्रगति प्रतिवेदन)</small></h4>
        <p class="text-muted small mb-3 mt-1">Whole-class overview of CAS results. Open a student to print the official CDC progress report.</p>
    </div></div>
    <div class="app-content"><div class="container-fluid"><x-alert />

        <div class="card border-0 shadow-sm mb-4"><div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Class</label>
                    <select name="class_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Select class…</option>
                        @foreach($getClass as $c)
                            <option value="{{ $c->id }}" @selected($classId == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div></div>

        @if($classId && $rows->isNotEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3"><strong>{{ $rows->count() }} students — {{ $session->name ?? '' }}</strong></div>
                <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
                    <thead><tr class="table-light text-uppercase text-secondary small">
                        <th class="ps-4">Student</th>
                        @foreach($subjects as $s)<th class="text-center">{{ \Illuminate\Support\Str::limit($s->name, 12) }}</th>@endforeach
                        <th class="text-center">Overall</th>
                        <th class="text-center">Attendance</th>
                        <th class="text-center pe-4">Report</th>
                    </tr></thead>
                    <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ trim($row['student']->name . ' ' . ($row['student']->last_name ?? '')) }}</div>
                                <div class="text-muted small">Roll {{ $row['student']->roll_number ?? '—' }}</div>
                            </td>
                            @foreach($subjects as $s)
                                @php $sub = collect($row['report']['subjects'])->first(fn ($r) => $r['subject']->id === $s->id); @endphp
                                <td class="text-center">
                                    @if($sub && $sub['percent'] !== null)
                                        <span class="fw-bold">{{ $sub['grade']['letter'] ?? '' }}</span>
                                        <div class="text-muted small">{{ round($sub['percent']) }}%</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-center">
                                @if($row['overall']['percent'] !== null)
                                    <span class="badge {{ ($row['overall']['grade']['letter'] ?? '') === 'NG' ? 'bg-danger' : 'bg-success' }}">{{ $row['overall']['grade']['letter'] ?? '' }} · {{ round($row['overall']['percent']) }}%</span>
                                @else
                                    <span class="badge bg-light text-secondary border">no ratings</span>
                                @endif
                            </td>
                            <td class="text-center small">
                                {{ $row['report']['attendance']['percent'] !== null ? $row['report']['attendance']['percent'] . '%' : '—' }}
                            </td>
                            <td class="text-center pe-4">
                                <a class="btn btn-sm btn-outline-primary" target="_blank"
                                   href="{{ route('admin.cas.report.progress.print', ['class_id' => $classId, 'student_id' => $row['student']->id]) }}">
                                    <i class="bi bi-printer me-1"></i>प्रगति प्रतिवेदन
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            </div>
        @elseif($classId)
            <div class="alert alert-warning"><i class="bi bi-people me-1"></i>No students in this class.</div>
        @endif
    </div></div>
</main>
@endsection
