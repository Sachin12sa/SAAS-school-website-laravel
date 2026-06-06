@extends('tenant.sms.layouts.app')

@section('style')
<style>
/* ── Fee Structure Setup ─────────────────────────────────── */
.fs-header-bar {
    background:#fff;border:1px solid #e2e8f0;border-radius:12px;
    padding:.8rem 1.2rem;margin-bottom:1rem;
    display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;
}
.fs-header-bar select {
    border:1px solid #e2e8f0;border-radius:8px;padding:.38rem .7rem;
    font-size:.88rem;background:#f8fafc;min-width:150px;
}
.fs-header-bar select:focus{outline:none;border-color:#1d4ed8}

.fs-title {
    font-size:1.1rem;font-weight:800;color:#0f172a;margin:0 0 .75rem;
    padding:.5rem 0;border-bottom:2px solid #e2e8f0;
}

/* Fee group header row */
.fs-group-row td {
    background:#f8fafc;
    font-weight:700;font-size:.82rem;color:#374151;
    text-transform:uppercase;letter-spacing:.05em;
    padding:.55rem 1rem;border-top:2px solid #e2e8f0;
}
.fs-group-total {
    font-size:.95rem;font-weight:800;color:#1d4ed8;
}

/* Fee row */
.fs-fee-row td { padding:.55rem 1rem; vertical-align:middle; }
.fs-fee-row:hover td { background:#f0f7ff; }
.fs-fee-row td:first-child { width:40px; text-align:center; }

/* Fee name + type */
.fs-fee-name { font-size:.9rem; font-weight:600; color:#0f172a; }
.fs-fee-type { font-size:.72rem; color:#64748b; margin-top:1px; }
.fs-type-pill {
    display:inline-block;padding:.1rem .5rem;border-radius:5px;
    font-size:.7rem;font-weight:600;
}
.fs-type-recurring    { background:#dcfce7;color:#16a34a; }
.fs-type-nonrecurring { background:#f1f5f9;color:#475569; }

/* Amount input */
.fs-amount-input {
    width:130px;border:1.5px solid #e2e8f0;border-radius:8px;
    padding:.35rem .6rem;font-size:.88rem;text-align:right;
    background:#fff;transition:.12s;
}
.fs-amount-input:focus{outline:none;border-color:#1d4ed8;background:#eff6ff}
.fs-amount-input:disabled{background:#f8fafc;color:#94a3b8}
.fs-amount-input.overridden{border-color:#1d4ed8;background:#eff6ff;font-weight:600}

/* Disabled row */
.fs-fee-row.row-disabled .fs-fee-name { color:#94a3b8; }
.fs-fee-row.row-disabled .fs-amount-input { opacity:.4; }

/* Set for all grades checkbox cell */
.fs-all-grades-cell { text-align:center;width:120px; }

/* Save bar */
.fs-save-bar {
    position:sticky;bottom:0;background:#fff;border-top:2px solid #e2e8f0;
    padding:.75rem 1.25rem;display:flex;align-items:center;justify-content:space-between;
    gap:1rem;z-index:10;
}
</style>
@endsection

@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col">
                    <h4 class="mb-0 fw-semibold"><i class="bi bi-grid-fill me-2 text-info"></i>Fee Structure Setup</h4>
                    <small class="text-muted">Define which fees apply to each class and at what amount.</small>
                </div>
                <div class="col-auto d-flex gap-2">
                    <a href="{{ route('admin.finance.fee-structure.invoice-hub') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-people-fill me-1"></i>Invoice Hub
                    </a>
                    <a href="{{ route('admin.finance.fee-types.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-tags-fill me-1"></i>Fee Types
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">
            @include('tenant.sms.admin.finance._alerts')

            {{-- ── Top selector bar ─────────────────────────────────── --}}
            <form method="GET" class="fs-header-bar" id="selectorForm">
                <div>
                    <label class="d-block" style="font-size:.72rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px">Academic Year</label>
                    <select name="session_id" onchange="this.form.submit()">
                        @foreach($sessions as $s)
                            <option value="{{ $s->id }}" @selected($s->id == $sessionId)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="d-block" style="font-size:.72rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px">Grade / Class</label>
                    <select name="class_id" onchange="this.form.submit()">
                        <option value="">— Select Grade —</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" @selected($c->id == $selectedClassId)>
                                {{ $c->name }} ({{ $studentCounts[$c->id] ?? 0 }} students)
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($selectedClassId)
                <div class="ms-auto d-flex gap-2">
                    <form action="{{ route('admin.finance.fee-structure.clone') }}" method="POST" class="d-flex align-items-center gap-2" onsubmit="return confirm('Clone fee structure to another session?')">
                        @csrf
                        <input type="hidden" name="from_session_id" value="{{ $sessionId }}">
                        <small class="text-muted">Copy to session:</small>
                        <select name="to_session_id" class="fs-header-bar" style="min-width:120px">
                            @foreach($sessions as $s)<option value="{{ $s->id }}" @selected($s->id != $sessionId)>{{ $s->name }}</option>@endforeach
                        </select>
                        <button class="btn btn-warning btn-sm text-dark"><i class="bi bi-copy me-1"></i>Clone</button>
                    </form>
                </div>
                @endif
            </form>

            @if(!$selectedClassId)
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-grid-3x3 fs-2 d-block mb-2 opacity-50"></i>
                    Select an Academic Year and Grade to set up the fee structure.
                </div>
            </div>

            @else
            {{-- ── Fee setup form ────────────────────────────────────── --}}
            <form action="{{ route('admin.finance.fee-structure.save') }}" method="POST" id="feeForm">
                @csrf
                <input type="hidden" name="session_id" value="{{ $sessionId }}">
                <input type="hidden" name="class_id" value="{{ $selectedClassId }}">

                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-0">

                        <div class="px-4 pt-3">
                            <p class="fs-title">Default Fee for {{ $selectedClassName }}</p>
                        </div>

                        <table class="table table-borderless mb-0">
                            <thead>
                                <tr style="background:#f8fafc">
                                    <th width="42" class="ps-4"></th>
                                    <th>Name</th>
                                    <th width="140">Type</th>
                                    <th width="160" class="text-end">Amount <span class="text-danger">*</span></th>
                                    <th width="130" class="text-center">Set for all grades</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    // Group fee types by frequency
                                    $grouped = $feeTypes->groupBy(function($ft) {
                                        return match($ft->frequency) {
                                            'monthly', 'quarterly' => 'Monthly Fee',
                                            'yearly'              => 'Yearly Fee',
                                            'one_time'            => 'One-Time Fee',
                                            default               => 'Other Fee',
                                        };
                                    });
                                    $groupOrder = ['Yearly Fee', 'Monthly Fee', 'One-Time Fee', 'Other Fee'];
                                @endphp

                                @foreach($groupOrder as $groupName)
                                @if(!isset($grouped[$groupName])) @continue @endif
                                @php
                                    $groupFees = $grouped[$groupName];
                                    $groupTotal = 0;
                                    foreach($groupFees as $ft) {
                                        $v = $matrixData[$ft->id] ?? null;
                                        if($v !== null) $groupTotal += $v;
                                        elseif(isset($enabledFees[$ft->id])) $groupTotal += $ft->amount;
                                    }
                                @endphp
                                <tr class="fs-group-row">
                                    <td class="ps-4" colspan="3">{{ $groupName }}</td>
                                    <td class="text-end pe-4">
                                        <span class="fs-group-total">{{ $groupTotal > 0 ? number_format($groupTotal, 2) : '' }}</span>
                                    </td>
                                    <td></td>
                                </tr>

                                @foreach($groupFees->sortBy('name') as $ft)
                                @php
                                    $currentAmount = $matrixData[$ft->id] ?? null;
                                    $isEnabled     = isset($enabledFees[$ft->id]);
                                    $isRecurring   = in_array($ft->frequency, ['monthly', 'quarterly', 'yearly']);
                                @endphp
                                <tr class="fs-fee-row {{ !$isEnabled ? 'row-disabled' : '' }}" id="row-{{ $ft->id }}">
                                    <td class="ps-4">
                                        <input type="checkbox" name="enabled[{{ $ft->id }}]" value="1"
                                               class="form-check-input fee-enable-cb"
                                               data-id="{{ $ft->id }}"
                                               {{ $isEnabled ? 'checked' : '' }}>
                                    </td>
                                    <td>
                                        <div class="fs-fee-name">{{ $ft->name }}</div>
                                    </td>
                                    <td>
                                        <span class="fs-type-pill {{ $isRecurring ? 'fs-type-recurring' : 'fs-type-nonrecurring' }}">
                                            {{ $isRecurring ? 'Recurring' : 'Non-Recurring' }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <input type="number"
                                               name="amounts[{{ $ft->id }}]"
                                               class="fs-amount-input {{ $currentAmount !== null ? 'overridden' : '' }}"
                                               id="amt-{{ $ft->id }}"
                                               value="{{ $currentAmount !== null ? $currentAmount : ($isEnabled ? $ft->amount : '') }}"
                                               placeholder="{{ number_format($ft->amount, 2) }}"
                                               step="0.01" min="0"
                                               {{ !$isEnabled ? 'disabled' : '' }}>
                                    </td>
                                    <td class="fs-all-grades-cell">
                                        <input type="checkbox" name="set_all_grades[{{ $ft->id }}]" value="1"
                                               class="form-check-input" title="Apply this amount to ALL grades">
                                    </td>
                                </tr>
                                @endforeach
                                @endforeach
                            </tbody>
                        </table>

                        {{-- Save bar --}}
                        <div class="fs-save-bar">
                            <div class="text-muted small">
                                <i class="bi bi-info-circle me-1"></i>
                                Check a fee to include it. Check "Set for all grades" to apply that amount to every class. Leave blank to use the fee type's default.
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('admin.finance.fee-structure.index', ['session_id' => $sessionId, 'class_id' => $selectedClassId]) }}"
                                   class="btn btn-light border">Reset</a>
                                <button type="submit" class="btn btn-success px-4">
                                    <i class="bi bi-save me-1"></i>Save Fee Structure
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            @endif

        </div>
    </div>
</main>

<script>
// Toggle row enabled/disabled when checkbox clicked
document.querySelectorAll('.fee-enable-cb').forEach(cb => {
    cb.addEventListener('change', function() {
        const id  = this.dataset.id;
        const row = document.getElementById('row-' + id);
        const amt = document.getElementById('amt-' + id);

        if (this.checked) {
            row.classList.remove('row-disabled');
            amt.disabled = false;
        } else {
            row.classList.add('row-disabled');
            amt.disabled = true;
            amt.value = '';
        }
    });
});

// Highlight overridden amounts
document.querySelectorAll('.fs-amount-input').forEach(inp => {
    inp.addEventListener('input', function() {
        this.classList.toggle('overridden', this.value !== '');
    });
});
</script>
@endsection
