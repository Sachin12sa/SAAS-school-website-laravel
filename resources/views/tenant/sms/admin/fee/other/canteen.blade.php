@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-cup-hot-fill me-2 text-danger"></i>Canteen Wallet</h4></div>
        <div class="col-auto"><a href="{{ route('admin.fee.other') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

        <div class="row g-2 mb-3">
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Total Balance</small><div class="fw-bold text-primary">Rs. {{ number_format($totalBalance, 2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Total Loaded</small><div class="fw-bold text-success">Rs. {{ number_format($totalLoaded, 2) }}</div></div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Total Spent</small><div class="fw-bold text-danger">Rs. {{ number_format($totalSpent, 2) }}</div></div></div></div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header border-0 py-2 px-3 d-flex justify-content-between" style="background:#f8fafc;border-bottom:1px solid #e2e8f0!important">
                <span class="small fw-semibold text-muted">{{ $students->count() }} enrolled students</span>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#loadModal"><i class="bi bi-plus me-1"></i>Load Wallet</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size:.86rem">
                    <thead class="table-light"><tr><th>Student</th><th>Class</th><th class="text-end">Balance</th><th class="text-end">Loaded</th><th class="text-end">Spent</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse($students as $s)
                        @php $w = $wallets[$s->id] ?? null; @endphp
                        <tr>
                            <td class="fw-semibold">{{ $s->name }}<small class="text-muted d-block">{{ $s->admission_number }}</small></td>
                            <td><small>{{ $s->myClass?->name }}</small></td>
                            <td class="text-end fw-bold text-primary">Rs. {{ number_format($w?->balance ?? 0, 2) }}</td>
                            <td class="text-end text-success">Rs. {{ number_format($w?->total_loaded ?? 0, 2) }}</td>
                            <td class="text-end text-danger">Rs. {{ number_format($w?->total_spent ?? 0, 2) }}</td>
                            <td>
                                <button class="btn btn-sm btn-outline-success load-btn"
                                    data-student-id="{{ $s->id }}" data-student-name="{{ $s->name }}"
                                    data-bs-toggle="modal" data-bs-target="#loadModal">
                                    <i class="bi bi-plus-circle me-1"></i>Load
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No canteen-enrolled students found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div></div>
</main>

<div class="modal fade" id="loadModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form action="{{ route('admin.fee.other.canteen.load') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header py-2"><h6 class="modal-title">Load Canteen Wallet</h6><button type="button" class="btn-close btn-sm" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small fw-semibold">Student</label>
                        <select name="student_id" id="loadStudentId" class="form-select form-select-sm" required>
                            <option value="">— Select —</option>
                            @foreach($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Amount (Rs.)</label><input type="number" name="amount" class="form-control form-control-sm" step="1" min="1" required></div>
                    <div class="mb-0"><label class="form-label small fw-semibold">Payment Method</label><select name="payment_method" class="form-select form-select-sm" required><option value="cash">Cash</option><option value="bank">Bank</option><option value="online">Online</option></select></div>
                </div>
                <div class="modal-footer py-2"><button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">Load Wallet</button></div>
            </div>
        </form>
    </div>
</div>
<script>
document.querySelectorAll('.load-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('loadStudentId').value = btn.dataset.studentId;
    });
});
</script>
@endsection
