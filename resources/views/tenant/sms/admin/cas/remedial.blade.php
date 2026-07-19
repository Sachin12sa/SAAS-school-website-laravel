@extends('tenant.sms.layouts.app')

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid">
        <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-life-preserver text-danger me-2"></i>Remedial Worklist <small class="text-muted fs-6">(सुधारात्मक सिकाइ)</small></h4>
        <p class="text-muted small mb-3 mt-1">Students currently at level 1–2 (आधारभूत वा कम). Per the guideline, run remedial learning and re-assess — everyone should reach level 3–4.</p>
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

        @if($classId)
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3"><strong>{{ $rows->count() }} indicator(s) below level 3</strong></div>
                <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
                    <thead><tr class="table-light text-uppercase text-secondary small">
                        <th class="ps-4">Student</th><th>Subject</th><th>Unit</th><th>Indicator</th>
                        <th class="text-center">Regular</th><th class="text-center">Re-assessed</th><th>Rated on</th>
                    </tr></thead>
                    <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ trim($r->student_name . ' ' . ($r->student_last_name ?? '')) }} <span class="text-muted small">#{{ $r->roll_number }}</span></td>
                            <td>{{ $r->subject_name }}</td>
                            <td class="small">{{ $r->unit_title }}</td>
                            <td class="small text-muted">{{ \Illuminate\Support\Str::limit($r->outcome_text, 70) }}</td>
                            <td class="text-center"><span class="badge {{ $r->regular_rating <= 2 ? 'bg-danger' : 'bg-primary' }}">{{ $r->regular_rating ?? '—' }}</span></td>
                            <td class="text-center">
                                @if($r->support_rating)
                                    <span class="badge {{ $r->support_rating <= 2 ? 'bg-warning text-dark' : 'bg-success' }}">{{ $r->support_rating }}</span>
                                @else
                                    <span class="badge bg-light text-secondary border">pending</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $r->regular_date ? bs_date($r->regular_date) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-emoji-smile fs-3 d-block mb-2"></i>No student is below level 3 — everyone is on track.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        @endif
    </div></div>
</main>
@endsection
