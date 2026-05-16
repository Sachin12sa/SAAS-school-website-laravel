@extends('tenant.sms.layouts.app')
@php $header_title = 'Hostel Rules'; @endphp

@section('content')
<div class="container-fluid py-3">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-book-fill me-2 text-primary"></i>Hostel Rules</h4>
            <p class="text-muted small mb-0">Define rules and penalties for hostel residents</p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addRuleModal">
            <i class="bi bi-plus-lg me-1"></i>Add Rule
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
            <form method="GET" action="{{ route('admin.hostel.rules-page') }}" class="row g-2 align-items-end">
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
                    <a href="{{ route('admin.hostel.rules-page') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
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
                            <th>Hostel</th>
                            <th>Rule Title</th>
                            <th>Description</th>
                            <th>Penalty (NPR)</th>
                            <th class="text-center pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rules as $rule)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td>{{ $rule->hostel->name ?? 'All Hostels' }}</td>
                            <td class="fw-semibold">{{ $rule->title }}</td>
                            <td class="text-muted small">
                                {{ \Illuminate\Support\Str::limit($rule->rule_description, 80) ?? '—' }}
                            </td>
                            <td>
                                @if($rule->penalty_amount)
                                    <span class="fw-semibold text-danger">{{ number_format($rule->penalty_amount) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                <form action="{{ route('admin.hostel.rules.store') }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this rule?')">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="_rule_id" value="{{ $rule->id }}">
                                    {{-- Note: implement destroy route as needed --}}
                                    <button type="button" class="btn btn-sm btn-outline-danger px-2"
                                        onclick="if(confirm('Delete this rule?')) this.closest('form').submit()">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-book fs-2 d-block mb-2"></i>No rules added yet
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add Rule Modal --}}
<div class="modal fade" id="addRuleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.hostel.rules.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Applies To Hostel</label>
                            <select name="hostel_id" class="form-select">
                                <option value="">All Hostels</option>
                                @foreach($hostels as $h)
                                    <option value="{{ $h->id }}">{{ $h->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Rule Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g. No guests after 8PM">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Description</label>
                            <textarea name="rule_description" class="form-control" rows="3" placeholder="Detailed rule description"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Penalty Amount (NPR)</label>
                            <input type="number" name="penalty_amount" class="form-control" min="0" step="0.01" placeholder="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
