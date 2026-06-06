@extends('tenant.sms.layouts.app')
@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col"><h4 class="mb-0 fw-semibold"><i class="bi bi-mortarboard-fill me-2 text-success"></i>Coaching Finance</h4></div>
        <div class="col-auto"><a href="{{ route('admin.fee.other') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
    </div></div></div>
    <div class="app-content"><div class="container-fluid">
        @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-success bg-opacity-10 border-0 d-flex justify-content-between">
                        <h6 class="mb-0 fw-semibold text-success">Coaching Students</h6>
                        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#assignModal"><i class="bi bi-plus me-1"></i>Assign Coaching Fee</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" style="font-size:.86rem">
                            <thead class="table-light"><tr><th>Student</th><th>Class</th><th>Due Date</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($pendingFees as $f)
                                <tr><td class="fw-semibold">{{ $f->student?->name }}<small class="text-muted d-block">{{ $f->student?->admission_number }}</small></td>
                                    <td>{{ $f->student?->myClass?->name }}</td>
                                    <td>{{ $f->due_date ? \Carbon\Carbon::parse($f->due_date)->format('d M Y') : '—' }}</td>
                                    <td class="text-end">Rs. {{ number_format($f->final_amount, 2) }}</td>
                                    <td><span class="badge bg-{{ $f->status === 'paid'?'success':($f->status==='partial'?'warning':'danger') }}">{{ ucfirst($f->status) }}</span></td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No pending coaching fees.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-info bg-opacity-10 border-0"><h6 class="mb-0 fw-semibold text-info">Coaching Setting</h6></div>
                    <div class="card-body">
                        @if($coachingSetting)
                            <dl class="row mb-0 small">
                                <dt class="col-5 text-muted">Type</dt><dd class="col-7">{{ $coachingSetting->coaching_type }}</dd>
                                <dt class="col-5 text-muted">Monthly Fee</dt><dd class="col-7 fw-bold">Rs. {{ number_format($coachingSetting->monthly_amount, 2) }}</dd>
                                <dt class="col-5 text-muted">Billing Day</dt><dd class="col-7">{{ $coachingSetting->billing_day }}th of month</dd>
                            </dl>
                        @else
                            <p class="text-muted small">No coaching setting configured.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div></div>
</main>

<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.fee.other.coaching.assign') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Assign Coaching Fee</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-4"><label class="form-label fw-semibold small">Amount <span class="text-danger">*</span></label><input type="number" name="amount" class="form-control" value="{{ $coachingSetting?->monthly_amount ?? '' }}" step="0.01" min="1" required></div>
                        <div class="col-md-4"><label class="form-label fw-semibold small">Due Date <span class="text-danger">*</span></label><input type="date" name="due_date" class="form-control" value="{{ now()->endOfMonth()->toDateString() }}" required></div>
                        <div class="col-md-4"><label class="form-label fw-semibold small">Filter by Class</label><select id="coachClassFilter" class="form-select">
                            <option value="">All Classes</option>
                            @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select></div>
                    </div>
                    <label class="form-label fw-semibold small">Select Students <span class="text-danger">*</span></label>
                    <div class="row g-2" style="max-height:280px;overflow-y:auto">
                        @foreach($students as $s)
                        <div class="col-md-4 student-row" data-class="{{ $s->class_id }}">
                            <div class="form-check border rounded-2 p-2 {{ in_array($s->id, $alreadyAssignedThisMonth) ? 'bg-success bg-opacity-10' : '' }}">
                                <input type="checkbox" name="student_ids[]" value="{{ $s->id }}" class="form-check-input" {{ in_array($s->id, $alreadyAssignedThisMonth) ? 'checked disabled' : '' }}>
                                <label class="form-check-label small fw-semibold">{{ $s->name }}
                                    @if(in_array($s->id, $alreadyAssignedThisMonth))<span class="badge bg-success ms-1" style="font-size:.6rem">This month</span>@endif
                                </label>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Assign Fee</button></div>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('coachClassFilter').addEventListener('change', function() {
    const cid = this.value;
    document.querySelectorAll('.student-row').forEach(row => {
        row.style.display = !cid || row.dataset.class == cid ? '' : 'none';
    });
});
</script>
@endsection
