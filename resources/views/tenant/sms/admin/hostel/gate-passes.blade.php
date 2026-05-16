@extends('tenant.sms.layouts.app')
@php $header_title = 'Gate Passes'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-door-open me-2 text-primary"></i>Gate Passes</h4>
            <p class="text-muted small mb-0">Issue and track student gate passes</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#issuePassModal">
            <i class="bi bi-plus-lg me-1"></i>Issue Gate Pass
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
            <form method="GET" action="{{ route('admin.hostel.gate-passes-page') }}" class="row g-2 align-items-end">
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
                    <label class="form-label small fw-semibold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="Outside" {{ request('status') === 'Outside' ? 'selected' : '' }}>Outside</option>
                        <option value="Returned" {{ request('status') === 'Returned' ? 'selected' : '' }}>Returned</option>
                        <option value="Overdue" {{ request('status') === 'Overdue' ? 'selected' : '' }}>Overdue</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-primary btn-sm me-2">
                        <i class="bi bi-funnel-fill me-1"></i>Filter
                    </button>
                    <a href="{{ route('admin.hostel.gate-passes-page') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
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
                            <th>Purpose</th>
                            <th>Out At</th>
                            <th>Expected Return</th>
                            <th>Returned At</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($passes as $pass)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td class="fw-semibold">
                                {{ trim(($pass->student->name ?? '') . ' ' . ($pass->student->last_name ?? '')) }}
                            </td>
                            <td>{{ $pass->hostel->name ?? '—' }}</td>
                            <td>
                                <span title="{{ $pass->purpose }}">
                                    {{ \Illuminate\Support\Str::limit($pass->purpose, 40) ?? '—' }}
                                </span>
                            </td>
                            <td class="text-muted small">
                                {{ $pass->out_at ? \Carbon\Carbon::parse($pass->out_at)->format('d M Y h:i A') : '—' }}
                            </td>
                            <td class="text-muted small">
                                {{ $pass->expected_return_at ? \Carbon\Carbon::parse($pass->expected_return_at)->format('d M Y h:i A') : '—' }}
                            </td>
                            <td class="text-muted small">
                                {{ $pass->returned_at ? \Carbon\Carbon::parse($pass->returned_at)->format('d M Y h:i A') : '—' }}
                            </td>
                            <td>
                                @php
                                    $statusColors = ['Outside' => 'warning', 'Returned' => 'success', 'Overdue' => 'danger'];
                                    $sc = $statusColors[$pass->status] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $sc }} bg-opacity-85">{{ $pass->status }}</span>
                            </td>
                            <td class="text-center pe-4">
                                @if($pass->status === 'Outside')
                                <form action="{{ route('admin.hostel.gate-passes.return', $pass->id) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Mark this student as returned?')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-success px-2">
                                        <i class="bi bi-box-arrow-in-left"></i> Return
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-door-open fs-2 d-block mb-2"></i>No gate passes found
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Issue Gate Pass Modal --}}
<div class="modal fade" id="issuePassModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-door-open me-2 text-primary"></i>Issue Gate Pass</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.hostel.gate-passes.store') }}" method="POST">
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
                            <label class="form-label fw-semibold">Out At <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="out_at" class="form-control"
                                value="{{ now()->format('Y-m-d\TH:i') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Expected Return <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="expected_return_at" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Purpose</label>
                            <textarea name="purpose" class="form-control" rows="2" placeholder="Reason for going out"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Issue Pass</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
