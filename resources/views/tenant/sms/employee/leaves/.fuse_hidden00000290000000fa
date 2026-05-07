@extends('tenant.sms.layouts.app')

@section('style') @include('tenant.sms.admin.payroll._styles') @endsection

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <h4 class="fw-semibold mb-0"><i class="bi bi-calendar2-check-fill text-success me-2"></i>My Leave Request</h4>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <x-alert />

        <div class="hr-panel mb-4">
            <div class="panel-head">
                <h6 class="panel-title"><i class="bi bi-pencil-square me-1"></i>Leave Request</h6>
            </div>
            <div class="panel-body">
                <form method="POST" action="{{ route('sms.employee.leaves.store') }}" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">Applicant</label>
                        <input class="form-control" value="{{ $user->name }} {{ $user->last_name }}" disabled>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Leave Category *</label>
                        <select name="staff_leave_category_id" class="form-select" required>
                            <option value="">Select</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">
                                    {{ $category->name }} ({{ $category->days }} days)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Start *</label>
                        <input name="start_date" type="date" class="form-control" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">End *</label>
                        <input name="end_date" type="date" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reason</label>
                        <textarea name="reason" rows="4" class="form-control"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Attachment</label>
                        <input name="attachment" type="file" class="form-control">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-success w-100"><i class="bi bi-save me-1"></i>Save</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="hr-panel">
            <div class="panel-head">
                <h6 class="panel-title"><i class="bi bi-people-fill me-1"></i>Leave List</h6>
            </div>
            <div class="panel-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mini-table mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Category</th>
                                <th>Start</th>
                                <th>End</th>
                                <th>Days</th>
                                <th>Status</th>
                                <th>Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($leaves as $leave)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $leave->category?->name }}</td>
                                    <td>{{ $leave->start_date?->format('d M Y') }}</td>
                                    <td>{{ $leave->end_date?->format('d M Y') }}</td>
                                    <td>{{ $leave->days }}</td>
                                    <td>
                                        <span class="pay-badge bg-{{ ['pending' => 'warning', 'accepted' => 'success', 'rejected' => 'danger'][$leave->status] }} text-white">
                                            {{ ucfirst($leave->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $leave->comments ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No leave requests found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">{{ $leaves->links() }}</div>
        </div>
    </div>
</div>
@endsection
