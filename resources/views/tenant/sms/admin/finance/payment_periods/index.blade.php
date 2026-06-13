@extends('tenant.sms.layouts.app')
@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-clock-history me-2 text-info"></i>Payment Periods</h4>
                    <small class="text-muted">Set start, end, and due dates for each billing period. Used when generating invoices.</small>
                </div>
                <div class="col-sm-6 text-sm-end d-flex gap-1 justify-content-end">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPeriodModal">
                        <i class="bi bi-plus-circle me-1"></i>Add Term/Custom
                    </button>
                    <a href="{{ route('admin.finance.setup.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>Setup
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            {{-- Session selector --}}
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-body py-2 d-flex align-items-center gap-3 flex-wrap">
                    <form class="d-flex align-items-center gap-2">
                        <label class="form-label mb-0 small fw-semibold">Session:</label>
                        <select name="session_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach($sessions as $s)
                                <option value="{{ $s->id }}" @selected($s->id == $sessionId)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </form>

                    @php $hasMonthly = $periods->where('period_type', 'monthly')->count(); @endphp
                    @if($hasMonthly === 0 && $sessionId)
                    <form action="{{ route('admin.finance.payment-periods.seed-monthly') }}" method="POST" class="ms-auto">
                        @csrf
                        <input type="hidden" name="academic_session_id" value="{{ $sessionId }}">
                        <button class="btn btn-info btn-sm text-white">
                            <i class="bi bi-calendar-plus me-1"></i>Seed 12 Nepali Months
                        </button>
                    </form>
                    @endif
                </div>
            </div>

            {{-- All periods in one unified editable table --}}
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header border-0 py-2 px-3 d-flex justify-content-between align-items-center" style="background:#f8fafc;border-bottom:1px solid #e2e8f0!important">
                    <span class="small fw-bold text-muted">{{ $periods->count() }} period(s)</span>
                    <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Click <i class="bi bi-pencil"></i> to set dates on any period</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size:.88rem">
                        <thead class="table-light">
                            <tr>
                                <th width="32" class="text-center">#</th>
                                <th>Period Name</th>
                                <th width="90">Type</th>
                                <th width="130">Start Date</th>
                                <th width="130">End Date</th>
                                <th width="130">Due Date <span class="text-danger">*</span></th>
                                <th width="110">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($periods->sortBy('sort_order') as $p)
                            <tr>
                                <td class="text-center text-muted small">{{ $p->month_number ?? $p->sort_order }}</td>
                                <td class="fw-semibold">{{ $p->name }}</td>
                                <td>
                                    @php $typeColor = match($p->period_type) { 'monthly'=>'info', 'term'=>'warning', default=>'secondary' }; @endphp
                                    <span class="badge bg-{{ $typeColor }} bg-opacity-15 text-{{ $typeColor }}" style="font-size:.7rem;border:1px solid;border-color:var(--bs-{{ $typeColor }}-rgb,0,0,0)">
                                        {{ ucfirst($p->period_type) }}
                                    </span>
                                </td>
                                <td>
                                    @if($p->start_date)
                                        <span class="text-success small">{{ bs_date($p->start_date, 'd M Y') }}</span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($p->end_date)
                                        <span class="text-secondary small">{{ bs_date($p->end_date, 'd M Y') }}</span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($p->due_date)
                                        <span class="fw-semibold text-danger small">{{ bs_date($p->due_date, 'd M Y') }}</span>
                                    @else
                                        <span class="text-warning small"><i class="bi bi-exclamation-circle me-1"></i>Not set</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary edit-period-btn"
                                                data-id="{{ $p->id }}"
                                                data-name="{{ $p->name }}"
                                                data-start="{{ $p->start_date?->format('Y-m-d') ?? '' }}"
                                                data-end="{{ $p->end_date?->format('Y-m-d') ?? '' }}"
                                                data-due="{{ $p->due_date?->format('Y-m-d') ?? '' }}"
                                                data-sort="{{ $p->sort_order ?? 0 }}"
                                                data-bs-toggle="modal" data-bs-target="#editPeriodModal"
                                                title="Edit dates">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('admin.finance.payment-periods.destroy', $p) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete period \'{{ addslashes($p->name) }}\'?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="bi bi-calendar-x d-block fs-2 mb-2 opacity-40"></i>
                                    No periods yet for this session.
                                    Seed the 12 Nepali months above, or add a custom term period.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

{{-- ══ ADD PERIOD MODAL ══ --}}
<div class="modal fade" id="addPeriodModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.finance.payment-periods.store') }}" method="POST">
            @csrf
            <input type="hidden" name="academic_session_id" value="{{ $sessionId }}">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Payment Period</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. First Installment, Term 1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Period Type</label>
                        <select name="period_type" class="form-select">
                            <option value="term">Term</option>
                            <option value="custom">Custom</option>
                        </select>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Start Date</label>
                            <input type="date" name="start_date" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">End Date</label>
                            <input type="date" name="end_date" class="form-control">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Due Date <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" class="form-control">
                            <small class="text-muted">Payment deadline</small>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="0" min="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Period</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ══ EDIT PERIOD MODAL ══ --}}
<div class="modal fade" id="editPeriodModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editPeriodForm" method="POST">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-pencil me-2 text-primary"></i>Edit: <span id="editPeriodLabel" class="text-primary"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Period Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editName" class="form-control" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Start Date</label>
                            <input type="date" name="start_date" id="editStart" class="form-control">
                            <small class="text-muted">Billing cycle begins</small>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">End Date</label>
                            <input type="date" name="end_date" id="editEnd" class="form-control">
                            <small class="text-muted">Billing cycle ends</small>
                        </div>
                    </div>
                    <div class="row mb-0">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Due Date</label>
                            <input type="date" name="due_date" id="editDue" class="form-control">
                            <small class="text-muted text-danger">Payment deadline — required</small>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Sort Order</label>
                            <input type="number" name="sort_order" id="editSort" class="form-control" min="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>Save Changes
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
const periodBaseUrl = '{{ url("admin/finance/payment-periods") }}';

document.querySelectorAll('.edit-period-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('editPeriodForm').action = periodBaseUrl + '/' + btn.dataset.id;
        document.getElementById('editPeriodLabel').textContent = btn.dataset.name;
        document.getElementById('editName').value  = btn.dataset.name;
        document.getElementById('editStart').value = btn.dataset.start;
        document.getElementById('editEnd').value   = btn.dataset.end;
        document.getElementById('editDue').value   = btn.dataset.due;
        document.getElementById('editSort').value  = btn.dataset.sort;
    });
});
</script>
@endsection
