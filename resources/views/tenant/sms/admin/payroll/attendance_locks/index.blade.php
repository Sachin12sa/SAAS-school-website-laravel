@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.payroll._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-lock-fill text-danger me-2"></i>Attendance Locks</h4>
    <p class="text-muted small mb-0">Lock a period's attendance before generating payroll. Once locked, adjustments still work but raw attendance won't change payroll.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

<div class="row g-4">
    <div class="col-md-4">
        <div class="hr-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-lock me-1"></i>Lock a Period</h6></div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.payroll.attendance-locks.store') }}">@csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Month *</label>
                        <input type="month" name="locked_month" class="form-control" value="{{ now()->format('Y-m') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes (e.g. verified by HOD)"></textarea>
                    </div>
                    <button class="btn btn-danger w-100"><i class="bi bi-lock-fill me-1"></i>Lock Attendance</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="hr-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-list-ul me-1"></i>Lock History</h6></div>
            <div class="panel-body p-0"><div class="table-responsive"><table class="table table-hover mini-table mb-0">
                <thead><tr><th class="ps-3">Period</th><th>Locked By</th><th>Locked At</th><th>Status</th><th>Notes</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                @forelse($locks as $lock)
                <tr>
                    <td class="ps-3 fw-semibold">{{ $lock->locked_month }}</td>
                    <td>{{ $lock->lockedByUser->name ?? '—' }}</td>
                    <td class="text-muted small">{{ $lock->locked_at->format('d M Y, h:i A') }}</td>
                    <td>
                        @if($lock->status === 'locked')
                            <span class="badge bg-danger"><i class="bi bi-lock-fill me-1"></i>Locked</span>
                        @else
                            <span class="badge bg-secondary">Unlocked</span>
                        @endif
                    </td>
                    <td class="text-muted small">{{ $lock->notes ?? '—' }}</td>
                    <td class="text-center">
                        @if($lock->status === 'locked')
                        <x-confirm-modal :action="route('admin.payroll.attendance-locks.destroy', $lock)" message="Unlock attendance for {{ $lock->locked_month }}? This will allow attendance changes." method="DELETE">
                            <button class="btn btn-sm btn-outline-warning" type="button"><i class="bi bi-unlock"></i></button>
                        </x-confirm-modal>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">No locks yet.</td></tr>
                @endforelse
                </tbody>
            </table></div></div>
            <div class="card-footer">{{ $locks->links() }}</div>
        </div>
    </div>
</div>
</div></div>
@endsection
