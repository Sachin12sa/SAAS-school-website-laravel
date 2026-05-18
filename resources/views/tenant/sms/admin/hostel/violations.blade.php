@extends('tenant.sms.layouts.app')
@php $header_title = 'Hostel Violations'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle-fill me-2 text-danger"></i>Violations</h4>
            <p class="text-muted small mb-0">Track rule violations and fines</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addViolationModal">
            <i class="bi bi-plus-lg me-1"></i>Record Violation
        </button>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.hostel.violations-page') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Hostel</label>
                    <select name="hostel_id" class="form-select form-select-sm">
                        <option value="">All Hostels</option>
                        @foreach($hostels as $h)
                            <option value="{{ $h->id }}" {{ request('hostel_id') == $h->id ? 'selected' : '' }}>{{ $h->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-funnel-fill me-1"></i>Filter
                    </button>
                    <a href="{{ route('admin.hostel.violations-page') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Student</th>
                            <th>Hostel</th>
                            <th>Violation</th>
                            <th>Rule</th>
                            <th>Fine</th>
                            <th>Action Taken</th>
                            <th>Date</th>
                            <th class="text-end">Finance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($violations as $violation)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td class="fw-semibold">
                                {{ trim(($violation->student->name ?? '') . ' ' . ($violation->student->last_name ?? '')) }}
                            </td>
                            <td>{{ $violation->hostel->name ?? '—' }}</td>
                            <td>
                                <div class="fw-semibold">{{ $violation->title }}</div>
                                @if($violation->description)
                                    <div class="text-muted small">{{ \Illuminate\Support\Str::limit($violation->description, 50) }}</div>
                                @endif
                            </td>
                            <td>{{ $violation->rule->title ?? '—' }}</td>
                            <td>
                                @if($violation->fine_amount)
                                    <span class="fw-semibold text-danger">NPR {{ number_format($violation->fine_amount) }}</span>
                                    <div class="small text-muted">{{ ucfirst($violation->fine_status ?? 'unpaid') }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $violation->action_taken ?? '—' }}</td>
                            <td class="text-muted small">
                                {{ $violation->reported_at ? \Carbon\Carbon::parse($violation->reported_at)->format('d M Y') : $violation->created_at->format('d M Y') }}
                            </td>
                            <td class="text-end">
                                @if((float)$violation->fine_amount > 0 && ($violation->fine_status ?? 'unpaid') === 'unpaid')
                                    <form method="POST" action="{{ route('admin.hostel.violations.collect', $violation) }}" class="d-inline-block mb-1">@csrf
                                        <input type="hidden" name="payment_method" value="cash">
                                        <input type="hidden" name="payment_date" value="{{ today()->toDateString() }}">
                                        <button class="btn btn-sm btn-outline-success">Collect</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.hostel.violations.waive', $violation) }}" class="d-inline-block">@csrf
                                        <input type="hidden" name="reason" value="Requested from hostel violation screen">
                                        <button class="btn btn-sm btn-outline-secondary">Request Waiver</button>
                                    </form>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-check-circle fs-2 d-block mb-2 text-success"></i>No violations recorded
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add Violation Modal --}}
<div class="modal fade" id="addViolationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2 text-danger"></i>Record Violation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.hostel.violations.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                            <select name="student_id" class="form-select" required>
                                <option value="">Select student</option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}">
                                        {{ trim($st->name . ' ' . $st->last_name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hostel <span class="text-danger">*</span></label>
                            <select name="hostel_id" class="form-select" required>
                                <option value="">Select hostel</option>
                                @foreach($hostels as $h)
                                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Violation Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g. Staying out after curfew">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Related Rule</label>
                            <select name="hostel_rule_id" class="form-select">
                                <option value="">None</option>
                                @foreach($rules as $rule)
                                    <option value="{{ $rule->id }}">{{ $rule->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Describe the violation"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Fine Amount (NPR)</label>
                            <input type="number" name="fine_amount" class="form-control" min="0" step="0.01" placeholder="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Reported Date <span class="text-danger">*</span></label>
                            <input type="date" name="reported_at" class="form-control" value="{{ today()->toDateString() }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Action Taken</label>
                            <input type="text" name="action_taken" class="form-control" placeholder="e.g. Warning issued, parents notified">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-save me-1"></i>Record</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
