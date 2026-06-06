@extends('tenant.sms.layouts.app')
@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-wallet2 me-2 text-primary"></i>Opening Balances</h4>
                    <small class="text-muted">Carry over arrears or advances from previous system/session</small>
                </div>
                <div class="col-sm-6 text-sm-end d-flex gap-1 justify-content-end flex-wrap">
                    <a href="{{ route('admin.finance.opening-balances.import-form') }}" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-upload me-1"></i>CSV Import
                    </a>
                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#autoGenModal">
                        <i class="bi bi-magic me-1"></i>Auto-Generate
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            {{-- Filters --}}
            <div class="card border-0 shadow-sm rounded-3 mb-3">
                <div class="card-body py-2">
                    <form class="row g-2 align-items-end">
                        <div class="col-auto">
                            <label class="form-label mb-0 small fw-semibold">Session:</label>
                            <select name="session_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">— Select Session —</option>
                                @foreach($sessions as $s)
                                    <option value="{{ $s->id }}" @selected($s->id == $sessionId)>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label mb-0 small fw-semibold">Class:</label>
                            <select name="class_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">— All Classes —</option>
                                @foreach($classes as $c)
                                    <option value="{{ $c->id }}" @selected($c->id == $classId)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="hidden" name="session_id" value="{{ $sessionId }}">
                    </form>
                </div>
            </div>

            @if($sessionId)
            {{-- Summary Bar --}}
            <div class="row g-2 mb-3">
                <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Students</small><div class="fw-bold">{{ $balances->count() }}</div></div></div></div>
                <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Total Arrears (Debit)</small><div class="fw-bold text-danger">Rs. {{ number_format($totals['total_debit'], 2) }}</div></div></div></div>
                <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Total Advances (Credit)</small><div class="fw-bold text-success">Rs. {{ number_format($totals['total_credit'], 2) }}</div></div></div></div>
                <div class="col-md-3"><div class="card border-0 shadow-sm rounded-3"><div class="card-body py-2 text-center"><small class="text-muted">Net Owed</small><div class="fw-bold text-primary">Rs. {{ number_format($totals['net'], 2) }}</div></div></div></div>
            </div>

            {{-- Ledger Table --}}
            <form action="{{ route('admin.finance.opening-balances.verify') }}" method="POST" id="verifyForm">
                @csrf
                <input type="hidden" name="session_id" value="{{ $sessionId }}">

                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-primary bg-opacity-10 border-0 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-semibold text-primary">Opening Balance Ledger</h6>
                        <button type="submit" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-check2-all me-1"></i> Mark Selected as Verified
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="35"><input type="checkbox" id="selectAll" class="form-check-input"></th>
                                        <th>Student</th>
                                        <th>Class</th>
                                        <th class="text-end">Arrears (Debit)</th>
                                        <th class="text-end">Advance (Credit)</th>
                                        <th class="text-end">Net</th>
                                        <th>Source</th>
                                        <th>Verified</th>
                                        <th>Edit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($balances as $ob)
                                    <tr class="{{ $ob->verified ? 'table-light' : '' }}">
                                        <td><input type="checkbox" name="ids[]" value="{{ $ob->id }}" class="form-check-input row-check"></td>
                                        <td>
                                            <span class="fw-semibold">{{ $ob->student?->name }}</span>
                                            @if($ob->student?->admission_number)
                                                <small class="text-muted d-block">{{ $ob->student->admission_number }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $ob->student?->myClass?->name ?? '—' }}</td>
                                        <td class="text-end {{ $ob->opening_debit > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                                            Rs. {{ number_format($ob->opening_debit, 2) }}
                                        </td>
                                        <td class="text-end {{ $ob->opening_credit > 0 ? 'text-success fw-semibold' : 'text-muted' }}">
                                            Rs. {{ number_format($ob->opening_credit, 2) }}
                                        </td>
                                        <td class="text-end fw-semibold {{ $ob->net_balance > 0 ? 'text-danger' : ($ob->net_balance < 0 ? 'text-success' : 'text-muted') }}">
                                            Rs. {{ number_format(abs($ob->net_balance), 2) }}
                                            @if($ob->net_balance > 0) <small class="text-muted">(owed)</small>
                                            @elseif($ob->net_balance < 0) <small class="text-muted">(credit)</small>
                                            @endif
                                        </td>
                                        <td><small class="text-muted">{{ $ob->source_description ?? '—' }}</small></td>
                                        <td>
                                            @if($ob->verified)
                                                <span class="badge bg-success"><i class="bi bi-check2"></i> Yes</span>
                                            @else
                                                <span class="badge bg-light text-muted border">Pending</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-primary edit-ob-btn"
                                                data-student-id="{{ $ob->student_id }}"
                                                data-student-name="{{ $ob->student?->name }}"
                                                data-debit="{{ $ob->opening_debit }}"
                                                data-credit="{{ $ob->opening_credit }}"
                                                data-desc="{{ $ob->source_description }}"
                                                data-session="{{ $sessionId }}"
                                                data-bs-toggle="modal" data-bs-target="#editObModal">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="9" class="text-center text-muted py-4">
                                        No opening balances for this session.
                                        @if($sessionId)
                                            <a href="#" class="ms-2" data-bs-toggle="modal" data-bs-target="#addObModal">Add manually</a> or
                                            <a href="#" class="ms-1" data-bs-toggle="modal" data-bs-target="#autoGenModal">auto-generate from previous session</a>.
                                        @endif
                                    </td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </form>

            {{-- Add New Button --}}
            <div class="mt-2">
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addObModal">
                    <i class="bi bi-plus-circle me-1"></i> Add Opening Balance
                </button>
            </div>
            @else
            <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Select an academic session to view and manage opening balances.</div>
            @endif
        </div>
    </div>
</main>

{{-- Edit / Add Opening Balance Modal --}}
<div class="modal fade" id="addObModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.finance.opening-balances.upsert') }}" method="POST">
            @csrf
            <input type="hidden" name="academic_session_id" value="{{ $sessionId }}">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Opening Balance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Class</label>
                        <select id="modalClass" class="form-select">
                            <option value="">— Select Class —</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Student <span class="text-danger">*</span></label>
                        <select name="student_id" id="modalStudent" class="form-select" required>
                            <option value="">— Select Class First —</option>
                        </select>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label">Arrears / Debit (Rs.)</label>
                            <input type="number" name="opening_debit" class="form-control" step="0.01" min="0" value="0">
                            <small class="text-muted">Amount student owes</small>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Advance / Credit (Rs.)</label>
                            <input type="number" name="opening_credit" class="form-control" step="0.01" min="0" value="0">
                            <small class="text-muted">Amount already paid</small>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Source Description</label>
                        <input type="text" name="source_description" class="form-control" placeholder="e.g. Carried from old system">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Balance</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Edit Opening Balance Modal --}}
<div class="modal fade" id="editObModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.finance.opening-balances.upsert') }}" method="POST" id="editObForm">
            @csrf
            <input type="hidden" name="academic_session_id" id="editObSession" value="{{ $sessionId }}">
            <input type="hidden" name="student_id" id="editObStudentId">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Edit — <span id="editObStudentName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="form-label">Arrears / Debit (Rs.)</label>
                            <input type="number" name="opening_debit" id="editObDebit" class="form-control" step="0.01" min="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Advance / Credit (Rs.)</label>
                            <input type="number" name="opening_credit" id="editObCredit" class="form-control" step="0.01" min="0">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Source Description</label>
                        <input type="text" name="source_description" id="editObDesc" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Auto-Generate Modal --}}
<div class="modal fade" id="autoGenModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.finance.opening-balances.auto-generate') }}" method="POST" onsubmit="return confirm('This will auto-generate opening balances from the previous session\'s unpaid invoices. Continue?')">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="bi bi-magic me-2"></i>Auto-Generate from Previous Session</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p class="text-muted small">This calculates each student's unpaid invoice balance from the source session and creates their opening debit (arrears) for the target session.</p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">From Session (Source)</label>
                        <select name="from_session_id" class="form-select" required>
                            @foreach($sessions as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">To Session (Target)</label>
                        <select name="to_session_id" class="form-select" required>
                            @foreach($sessions as $s)
                                <option value="{{ $s->id }}" @selected($s->id == $sessionId)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-magic me-1"></i>Generate</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Select all checkboxes
document.getElementById('selectAll')?.addEventListener('change', function() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked);
});

// Dynamic student load by class
document.getElementById('modalClass')?.addEventListener('change', function() {
    const classId = this.value;
    const sel = document.getElementById('modalStudent');
    sel.innerHTML = '<option>Loading...</option>';
    if (!classId) { sel.innerHTML = '<option value="">— Select Class First —</option>'; return; }

    fetch('{{ route("admin.finance.opening-balances.students-by-class") }}?class_id=' + classId)
        .then(r => r.json())
        .then(students => {
            sel.innerHTML = '<option value="">— Select Student —</option>' +
                students.map(s => `<option value="${s.id}">${s.name}${s.admission_number ? ' ('+s.admission_number+')' : ''}</option>`).join('');
        });
});

// Populate edit modal
document.querySelectorAll('.edit-ob-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('editObStudentId').value   = btn.dataset.studentId;
        document.getElementById('editObStudentName').textContent = btn.dataset.studentName;
        document.getElementById('editObDebit').value       = btn.dataset.debit;
        document.getElementById('editObCredit').value      = btn.dataset.credit;
        document.getElementById('editObDesc').value        = btn.dataset.desc;
        document.getElementById('editObSession').value     = btn.dataset.session;
    });
});
</script>
@endsection
