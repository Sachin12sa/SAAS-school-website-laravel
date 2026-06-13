@extends('tenant.sms.layouts.app')

@section('style')
<style>
/* ── Invoice Hub ──────────────────────────────────────── */
.hub-action-bar {
    background: #0f172a;
    border-radius: 14px;
    padding: 1.1rem 1.4rem;
    margin-bottom: 1.25rem;
    display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;
}
.hub-action-label { color: rgba(255,255,255,.5); font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; white-space: nowrap; }
.hub-action-title { color: #fff; font-size: .95rem; font-weight: 700; }
.hub-select-count { background: rgba(255,255,255,.08); color: #fff; border-radius: 8px; padding: .3rem .75rem; font-size: .83rem; font-weight: 600; }
.hub-action-count-val { color: #38bdf8; font-size: 1.2rem; font-weight: 800; }

.action-card {
    flex: 1; min-width: 140px; max-width: 200px;
    background: rgba(255,255,255,.06); border: 1.5px solid rgba(255,255,255,.1);
    border-radius: 10px; padding: .65rem .9rem; cursor: pointer;
    transition: all .15s; text-align: center; color: #fff;
    text-decoration: none; display: block;
}
.action-card:hover, .action-card.active-action {
    background: rgba(255,255,255,.14); border-color: rgba(56,189,248,.6); color: #fff;
}
.action-card i { font-size: 1.3rem; display: block; margin-bottom: .3rem; }
.action-card span { font-size: .78rem; font-weight: 600; display: block; }
.action-card small { font-size: .67rem; color: rgba(255,255,255,.5); }

.action-btn {
    padding: .55rem 1.2rem; border-radius: 8px; font-weight: 700;
    font-size: .88rem; cursor: pointer; border: none; transition: all .15s;
}
.action-btn-primary { background: #1d4ed8; color: #fff; }
.action-btn-primary:hover { background: #1e40af; }
.action-btn-success { background: #16a34a; color: #fff; }
.action-btn-success:hover { background: #15803d; }
.action-btn-warning { background: #d97706; color: #fff; }
.action-btn-warning:hover { background: #b45309; }

/* Student grid */
.student-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: .6rem; }
.student-card {
    border: 1.5px solid #e2e8f0; border-radius: 10px; padding: .65rem .9rem;
    display: flex; align-items: center; gap: .75rem; cursor: pointer;
    transition: all .12s; background: #fff;
}
.student-card:hover { border-color: #1d4ed8; background: #f0f7ff; }
.student-card.selected { border-color: #1d4ed8; background: #dbeafe; }
.student-card input[type=checkbox] { width: 16px; height: 16px; flex-shrink: 0; cursor: pointer; }
.student-avatar {
    width: 36px; height: 36px; border-radius: 9px;
    background: linear-gradient(135deg, #1d4ed8, #7c3aed);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: .85rem; font-weight: 700; flex-shrink: 0;
}
.student-name { font-weight: 600; font-size: .87rem; color: #0f172a; line-height: 1.2; }
.student-adm  { font-size: .73rem; color: #64748b; }
.student-status { margin-left: auto; flex-shrink: 0; }

/* Fee preview */
.fee-preview-table { font-size: .82rem; }
.fee-preview-table th { font-weight: 600; font-size: .72rem; color: #64748b; text-transform: uppercase; }
</style>
@endsection

@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-people-fill me-2 text-primary"></i>Invoice Hub</h4>
                    <small class="text-muted">Select students → choose an action → execute for all selected at once</small>
                </div>
                <div class="col-auto d-flex gap-2">
                    <a href="{{ route('admin.finance.fee-structure.index', ['session_id' => $sessionId]) }}" class="btn btn-outline-info btn-sm">
                        <i class="bi bi-grid-3x3 me-1"></i>Fee Matrix
                    </a>
                    <a href="{{ route('admin.finance.invoices.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-file-earmark-text me-1"></i>All Invoices
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            {{-- ══ ACTION BAR ══ --}}
            <div class="hub-action-bar">
                <div>
                    <div class="hub-action-label">Invoice Hub</div>
                    <div class="hub-action-title">
                        <span class="hub-action-count-val" id="selectedCount">0</span>
                        students selected
                    </div>
                </div>

                {{-- Action Cards --}}
                <div class="d-flex gap-2 flex-wrap flex-grow-1">
                    <a class="action-card active-action" id="action-generate" href="#"
                       onclick="setAction('generate'); return false;">
                        <i class="bi bi-file-earmark-plus-fill" style="color:#38bdf8"></i>
                        <span>Generate Invoices</span>
                        <small>from fee structure</small>
                    </a>
                    <a class="action-card" id="action-view" href="#"
                       onclick="setAction('view'); return false;">
                        <i class="bi bi-person-lines-fill" style="color:#a78bfa"></i>
                        <span>View Billing Sheet</span>
                        <small>individual student</small>
                    </a>
                    <a class="action-card" id="action-discount" href="#"
                       onclick="setAction('discount'); return false;">
                        <i class="bi bi-percent" style="color:#34d399"></i>
                        <span>Assign Discount</span>
                        <small>to selected students</small>
                    </a>
                </div>

                {{-- Execute button --}}
                <div class="d-flex flex-column gap-2">
                    <button type="button" id="executeBtn" onclick="executeAction()" class="action-btn action-btn-primary">
                        <i class="bi bi-lightning-fill me-1"></i>Execute
                    </button>
                    <button type="button" onclick="selectAll(true)" class="action-btn" style="background:rgba(255,255,255,.1);color:#fff;font-size:.75rem;padding:.3rem .75rem">
                        Select All
                    </button>
                    <button type="button" onclick="selectAll(false)" class="action-btn" style="background:rgba(255,255,255,.06);color:rgba(255,255,255,.5);font-size:.75rem;padding:.3rem .75rem">
                        Clear
                    </button>
                </div>
            </div>

            <div class="row g-3">

                {{-- ══ LEFT: Filters + Student Grid ══ --}}
                <div class="col-lg-8">

                    {{-- Filter bar --}}
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-body py-2">
                            <form method="GET" class="row g-2 align-items-end">
                                <div class="col-auto">
                                    <label class="form-label small fw-semibold mb-1">Session</label>
                                    <select name="session_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                        @foreach($sessions as $s)
                                            <option value="{{ $s->id }}" @selected($s->id==$sessionId)>{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-auto">
                                    <label class="form-label small fw-semibold mb-1">Class <span class="text-danger">*</span></label>
                                    <select name="class_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">— Select Class —</option>
                                        @foreach($classes as $c)
                                            <option value="{{ $c->id }}" @selected($c->id==$classId)>{{ $c->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Student grid --}}
                    @if($classId && $students->isEmpty())
                    <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>No students in this class.</div>

                    @elseif($students->isNotEmpty())
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header bg-light border-0 d-flex justify-content-between align-items-center py-2">
                            <span class="fw-semibold small">
                                {{ $students->first()?->myClass?->name }} — {{ $students->count() }} students
                            </span>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="text" id="studentFilter" class="form-control form-control-sm" placeholder="Search..." style="width:160px"
                                       oninput="filterStudents(this.value)">
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <div class="student-grid" id="studentGrid">
                                @foreach($students as $s)
                                <div class="student-card" data-student="{{ $s->id }}" data-name="{{ strtolower($s->name) }}"
                                     onclick="toggleStudent(this)">
                                    <input type="checkbox" class="student-check" value="{{ $s->id }}" onclick="event.stopPropagation()">
                                    <div class="student-avatar">{{ strtoupper(substr($s->name, 0, 2)) }}</div>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="student-name text-truncate">{{ $s->name }}</div>
                                        <div class="student-adm">{{ $s->admission_number ?? 'No Adm #' }}</div>
                                    </div>
                                    <div class="student-status">
                                        @php
                                            $hasInvoice = \App\Models\Finance\Invoice::forStudent($s->id)
                                                ->when($sessionId, fn($q)=>$q->forSession($sessionId))
                                                ->where('status','!=','cancelled')
                                                ->exists();
                                        @endphp
                                        @if($hasInvoice)
                                            <span title="Has invoice" style="color:#16a34a;font-size:.85rem"><i class="bi bi-check-circle-fill"></i></span>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    @else
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-body text-center py-5 text-muted">
                            <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                            Select a class above to see students.
                        </div>
                    </div>
                    @endif
                </div>

                {{-- ══ RIGHT: Fee Structure Preview + Discount Panel ══ --}}
                <div class="col-lg-4">

                    {{-- Fee structure for selected class --}}
                    @if($classId)
                    <div class="card border-0 shadow-sm rounded-3 mb-3">
                        <div class="card-header bg-info bg-opacity-10 border-0 py-2">
                            <h6 class="mb-0 fw-semibold text-info small">
                                <i class="bi bi-grid-3x3 me-1"></i>Fee Structure for {{ $classes->firstWhere('id', $classId)?->name }}
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            @if(empty($matrixData))
                                <div class="text-center py-3 text-muted small">
                                    <i class="bi bi-exclamation-triangle me-1 text-warning"></i>
                                    No fee structure set for this class.
                                    <a href="{{ route('admin.finance.fee-structure.index', ['session_id' => $sessionId]) }}" class="d-block mt-1">Set up fee matrix →</a>
                                </div>
                            @else
                            <table class="table table-sm mb-0 fee-preview-table">
                                <thead class="table-light">
                                    <tr><th>Fee Type</th><th class="text-end">Amount</th></tr>
                                </thead>
                                <tbody>
                                    @foreach($feeTypes as $ft)
                                    @if(isset($matrixData[$ft->id]))
                                    <tr>
                                        <td>{{ $ft->name }}</td>
                                        <td class="text-end fw-semibold text-primary">Rs. {{ number_format($matrixData[$ft->id], 0) }}</td>
                                    </tr>
                                    @endif
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td class="fw-bold">Total per Invoice</td>
                                        <td class="text-end fw-bold text-success">
                                            Rs. {{ number_format(array_sum($matrixData), 0) }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                            @endif
                        </div>
                        @if(!empty($matrixData))
                        <div class="card-footer py-2">
                            <a href="{{ route('admin.finance.fee-structure.index', ['session_id' => $sessionId]) }}" class="btn btn-outline-info btn-sm w-100">
                                <i class="bi bi-pencil me-1"></i>Edit Fee Matrix
                            </a>
                        </div>
                        @endif
                    </div>
                    @endif

                    {{-- Discount panel (shown when action=discount) --}}
                    <div class="card border-0 shadow-sm rounded-3" id="discountPanel" style="display:none!important">
                        <div class="card-header bg-success bg-opacity-10 border-0 py-2">
                            <h6 class="mb-0 fw-semibold text-success small"><i class="bi bi-percent me-1"></i>Assign Discount</h6>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small">Select a discount from the registry to apply to all selected students.</p>
                            <a href="{{ route('admin.finance.discounts.index') }}" class="btn btn-sm btn-outline-success w-100">
                                <i class="bi bi-award-fill me-1"></i>Open Discount Registry →
                            </a>
                        </div>
                    </div>

                    {{-- How to use --}}
                    <div class="card border-0 shadow-sm rounded-3 mt-3">
                        <div class="card-body p-3">
                            <h6 class="fw-semibold mb-2 small text-muted">How This Works</h6>
                            <ol class="ps-3 mb-0" style="font-size:.78rem;color:#64748b;line-height:1.8">
                                <li>Select a class to load students</li>
                                <li>Check the students you want</li>
                                <li>Choose an action from the top bar</li>
                                <li><strong>Generate Invoices</strong> creates a draft invoice for each student, pre-filled with this class's fee structure</li>
                                <li>Go to Invoices to review, customize, and publish</li>
                            </ol>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Generate Invoice Options Modal --}}
            <div class="modal fade" id="generateModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('admin.finance.fee-structure.bulk-generate') }}" method="POST" id="generateForm">
                        @csrf
                        <input type="hidden" name="session_id" value="{{ $sessionId }}">
                        <input type="hidden" name="class_id" value="{{ $classId }}">
                        <div id="generateStudentInputs"></div>
                        <div class="modal-content">
                            <div class="modal-header" style="background:#0f172a;color:#fff;border-radius:12px 12px 0 0">
                                <h5 class="modal-title"><i class="bi bi-lightning-fill me-2 text-warning"></i>Generate Invoices</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p class="text-muted small mb-3">
                                    <strong id="generateCount">0</strong> student(s) selected.
                                    Each gets a draft invoice pre-filled with the fees you configure below.
                                </p>

                                {{-- ── Section 1: Billing Period ── --}}
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small d-flex align-items-center gap-1">
                                        <i class="bi bi-calendar-range text-info"></i> Billing Period
                                        <span class="badge bg-light text-muted border ms-1" style="font-size:.65rem;font-weight:500">Optional</span>
                                    </label>
                                    <select name="payment_period_id" class="form-select form-select-sm">
                                        <option value="">— No specific period —</option>
                                        @foreach($paymentPeriods as $period)
                                            <option value="{{ $period->id }}">
                                                {{ $period->name }}
                                                @if($period->due_date) (Due: {{ bs_date($period->due_date, 'd M Y') }}) @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @if($paymentPeriods->isEmpty())
                                        <small class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>No payment periods set up. <a href="{{ route('admin.finance.payment-periods.index') }}" target="_blank">Set them up →</a></small>
                                    @else
                                        <small class="text-muted">The invoice will be linked to this period and use its due date.</small>
                                    @endif
                                </div>

                                {{-- ── Section 2: Discount ── --}}
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small d-flex align-items-center gap-1">
                                        <i class="bi bi-percent text-success"></i> Apply Discount / Scholarship
                                        <span class="badge bg-light text-muted border ms-1" style="font-size:.65rem;font-weight:500">Optional</span>
                                    </label>
                                    <select name="discount_registry_id" class="form-select form-select-sm">
                                        <option value="">— No discount —</option>
                                        @foreach($discountOptions as $disc)
                                            <option value="{{ $disc->id }}">
                                                {{ $disc->name }}
                                                ({{ $disc->value_type === 'percent' ? $disc->value.'%' : 'Rs.'.number_format($disc->value,0).' flat' }})
                                                {{ $disc->scope === 'global' ? '• All fees' : '• Selected fees' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if($discountOptions->isEmpty())
                                        <small class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>No discounts in registry. <a href="{{ route('admin.finance.discounts.create') }}" target="_blank">Create one →</a></small>
                                    @else
                                        <small class="text-muted">Discount applied to discountable fee lines on each generated invoice.</small>
                                    @endif
                                </div>

                                <hr class="my-3">

                                {{-- ── Section 3: Fee Inclusions ── --}}
                                <div class="mb-2">
                                    <div class="fw-semibold small mb-2 text-muted text-uppercase" style="font-size:.7rem;letter-spacing:.05em">Additional Fees to Include</div>
                                </div>

                                {{-- Academic (always) --}}
                                <div class="border rounded-3 p-2 mb-2 d-flex align-items-center gap-2" style="background:#f0f7ff;border-color:#bfdbfe!important">
                                    <i class="bi bi-check-circle-fill text-primary"></i>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold small">Academic Fees (Fee Structure Matrix)</div>
                                        <small class="text-muted">Always included — from class fee setup</small>
                                    </div>
                                    <span class="badge bg-primary" style="font-size:.65rem">Auto</span>
                                </div>

                                {{-- Hostel --}}
                                <div class="border rounded-3 p-2 mb-2">
                                    <div class="form-check d-flex align-items-center gap-2 mb-0">
                                        <input type="checkbox" name="include_hostel" value="1" class="form-check-input" id="cbHostel">
                                        <label class="form-check-label flex-grow-1" for="cbHostel">
                                            <span class="fw-semibold small"><i class="bi bi-building-fill me-1 text-info"></i>Hostel Fee</span>
                                            <small class="text-muted ms-1">— For students with active hostel allotments</small>
                                        </label>
                                    </div>
                                </div>

                                {{-- Transport --}}
                                <div class="border rounded-3 p-2 mb-2">
                                    <div class="form-check d-flex align-items-center gap-2 mb-0">
                                        <input type="checkbox" name="include_transport" value="1" class="form-check-input" id="cbTransport">
                                        <label class="form-check-label flex-grow-1" for="cbTransport">
                                            <span class="fw-semibold small"><i class="bi bi-bus-front-fill me-1 text-warning"></i>Transport Fee</span>
                                            <small class="text-muted ms-1">— For students with active bus allotments</small>
                                        </label>
                                    </div>
                                </div>

                                {{-- Coaching --}}
                                <div class="border rounded-3 p-2 mb-3">
                                    <div class="form-check d-flex align-items-center gap-2 mb-0">
                                        <input type="checkbox" name="include_coaching" value="1" class="form-check-input" id="cbCoaching">
                                        <label class="form-check-label flex-grow-1" for="cbCoaching">
                                            <span class="fw-semibold small"><i class="bi bi-mortarboard-fill me-1 text-success"></i>Coaching Fee</span>
                                            <small class="text-muted ms-1">— For students enrolled in coaching</small>
                                        </label>
                                    </div>
                                </div>

                                <div class="alert alert-light border small mb-0 rounded-3 py-2">
                                    <i class="bi bi-info-circle me-1 text-primary"></i>
                                    Created as <strong>drafts</strong>. Review before publishing. Students with an existing draft are <strong>skipped</strong>.
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary fw-semibold">
                                    <i class="bi bi-lightning-fill me-1"></i>Generate Invoices
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
let currentAction = 'generate';
const selectedIds = new Set();

// ── Toggle student card ─────────────────────────────────────────
function toggleStudent(card) {
    const cb = card.querySelector('.student-check');
    const id = parseInt(card.dataset.student);
    cb.checked = !cb.checked;
    card.classList.toggle('selected', cb.checked);
    if (cb.checked) selectedIds.add(id); else selectedIds.delete(id);
    updateCount();
}

// Sync checkbox clicks
document.querySelectorAll('.student-check').forEach(cb => {
    cb.addEventListener('change', function() {
        const card = this.closest('.student-card');
        const id = parseInt(card.dataset.student);
        card.classList.toggle('selected', this.checked);
        if (this.checked) selectedIds.add(id); else selectedIds.delete(id);
        updateCount();
    });
});

function updateCount() {
    document.getElementById('selectedCount').textContent = selectedIds.size;
    const btn = document.getElementById('executeBtn');
    btn.disabled = selectedIds.size === 0;
    btn.style.opacity = selectedIds.size === 0 ? '.5' : '1';
}

function selectAll(checked) {
    document.querySelectorAll('.student-card').forEach(card => {
        if (card.style.display === 'none') return;
        const cb = card.querySelector('.student-check');
        cb.checked = checked;
        card.classList.toggle('selected', checked);
        const id = parseInt(card.dataset.student);
        if (checked) selectedIds.add(id); else selectedIds.delete(id);
    });
    updateCount();
}

// ── Action selection ────────────────────────────────────────────
function setAction(action) {
    currentAction = action;
    document.querySelectorAll('.action-card').forEach(c => c.classList.remove('active-action'));
    document.getElementById('action-' + action)?.classList.add('active-action');

    // Show/hide discount panel
    const dp = document.getElementById('discountPanel');
    if (dp) dp.style.display = action === 'discount' ? '' : 'none';
}

// ── Execute ─────────────────────────────────────────────────────
function executeAction() {
    if (selectedIds.size === 0) {
        alert('Please select at least one student first.');
        return;
    }

    if (currentAction === 'generate') {
        // Populate student IDs into the modal form
        document.getElementById('generateStudentInputs').innerHTML = '';
        selectedIds.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'student_ids[]'; inp.value = id;
            document.getElementById('generateStudentInputs').appendChild(inp);
        });
        // Update count display in modal
        document.getElementById('generateCount').textContent = selectedIds.size;
        // Open the options modal
        new bootstrap.Modal(document.getElementById('generateModal')).show();
        return;

    } else if (currentAction === 'view') {
        if (selectedIds.size !== 1) {
            alert('Please select exactly one student to view their billing sheet.');
            return;
        }
        const id = [...selectedIds][0];
        window.location.href = `/admin/finance/invoices/students/${id}/billing-sheet`;

    } else if (currentAction === 'discount') {
        alert('To assign discounts: open the Discount Registry, find your discount, and use "Assign to Students".\n\nOr go to a student\'s billing sheet to see their active discounts.');
    }
}

// ── Search/filter ───────────────────────────────────────────────
function filterStudents(q) {
    const lq = q.toLowerCase();
    document.querySelectorAll('.student-card').forEach(card => {
        card.style.display = card.dataset.name.includes(lq) ? '' : 'none';
    });
}

// Initialize
updateCount();
</script>
@endsection
