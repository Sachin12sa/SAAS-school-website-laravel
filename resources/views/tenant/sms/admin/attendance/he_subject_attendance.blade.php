@extends('tenant.sms.layouts.app')
@php $header_title = 'HE Subject Attendance'; @endphp

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width:46px;height:46px;font-size:1.4rem;background:rgba(139,92,246,.12);color:#8b5cf6;">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-semibold">HE Subject-wise Attendance</h4>
                <span class="text-muted small">Per-subject attendance with 75% rule tracker</span>
            </div>
        </div>
        <a href="{{ route('admin.attendance.student') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>K-12 Attendance
        </a>
    </div>

    <x-alert />
    <div id="ajax-msg" class="alert mx-0 mb-3" style="display:none;"></div>

    {{-- Filter --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header border-bottom d-flex align-items-center gap-2 py-3">
            <i class="bi bi-funnel-fill" style="color:#8b5cf6;"></i>
            <h6 class="mb-0 fw-semibold">Select Program, Subject &amp; Date</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.attendance.he-subject') }}" class="row g-3 align-items-end" id="he-filter-form">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Program <span class="text-danger">*</span></label>
                    <select name="program_id" id="he-program" class="form-select" required onchange="loadBatchesAndLevels(this.value)">
                        <option value="">— Select Program —</option>
                        @foreach($programs as $prog)
                            <option value="{{ $prog->id }}" {{ request('program_id') == $prog->id ? 'selected' : '' }}>{{ $prog->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Batch</label>
                    <select name="batch_id" id="he-batch" class="form-select">
                        <option value="">— All Batches —</option>
                        @foreach($batches as $b)
                            <option value="{{ $b->id }}" {{ request('batch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Level / Semester</label>
                    <select name="level_id" id="he-level" class="form-select" onchange="loadSubjects(this.value)">
                        <option value="">— Select Level —</option>
                        @foreach($levels as $lv)
                            <option value="{{ $lv->id }}" {{ request('level_id') == $lv->id ? 'selected' : '' }}>{{ $lv->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Subject <span class="text-danger">*</span></label>
                    <select name="subject_id" id="he-subject" class="form-select" required>
                        <option value="">— Select Subject —</option>
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}" {{ request('subject_id') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Date <span class="text-danger">*</span></label>
                    <x-bs-date-input name="attendance_date" value="{{ request('attendance_date', today()->toDateString()) }}" class="form-control" required />
                </div>
                <div class="col-md-1 d-flex">
                    <button class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    @if($students->count())
    {{-- Quick-mark bar --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header border-bottom d-flex align-items-center gap-3 py-2 flex-wrap">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-person-check-fill me-1" style="color:#8b5cf6;"></i>Mark Subject Attendance</h6>
            <span class="text-muted small">
                <i class="bi bi-calendar3 me-1"></i>{{ \Carbon\Carbon::parse(request('attendance_date'))->format('d M Y') }}
            </span>
            <div class="ms-auto d-flex gap-2 flex-wrap">
                <span class="text-muted small fw-semibold">Mark All:</span>
                @foreach(\App\Models\StudentAttendanceModel::TYPES as $val => $opt)
                <button class="btn btn-sm btn-outline-{{ $opt['color'] }} mark-all-btn" data-val="{{ $val }}">
                    <i class="bi {{ $opt['icon'] }} me-1"></i>{{ $opt['label'] }}
                </button>
                @endforeach
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;">
                    <tr>
                        <th class="ps-3" width="40">#</th>
                        <th>Student</th>
                        <th>Mark Attendance</th>
                        <th style="width:200px;">Remarks</th>
                        <th class="text-center" style="width:110px;">Subject Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $student)
                    @php
                        $existing = $existingAttendance[$student->id] ?? null;
                        $existingType = $existing?->attendance_type;
                        $existingRemark = $existing?->remarks ?? '';
                    @endphp
                    <tr id="he-row-{{ $student->id }}" data-student-id="{{ $student->id }}">
                        <td class="ps-3 text-muted small">{{ $loop->iteration }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0 text-white"
                                     style="width:34px;height:34px;font-size:.78rem;background:#8b5cf6;">
                                    {{ strtoupper(substr($student->name,0,1)) }}{{ strtoupper(substr($student->last_name ?? '',0,1)) }}
                                </div>
                                <div>
                                    <div class="fw-semibold small">{{ $student->name }} {{ $student->last_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach(\App\Models\StudentAttendanceModel::TYPES as $val => $opt)
                                <label class="he-att-label d-flex align-items-center gap-1 px-3 py-1 rounded-pill border"
                                       style="cursor:pointer;font-size:.8rem;" data-color="{{ $opt['color'] }}">
                                    <input type="radio" class="d-none he-att-radio"
                                           name="he_att_{{ $student->id }}"
                                           value="{{ $val }}"
                                           data-student-id="{{ $student->id }}"
                                           {{ $existingType == $val ? 'checked' : '' }}>
                                    <i class="bi bi-circle-fill" style="font-size:.45rem;"></i>
                                    {{ $opt['label'] }}
                                </label>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm he-remark"
                                   data-student-id="{{ $student->id }}"
                                   value="{{ $existingRemark }}"
                                   placeholder="Optional note"
                                   maxlength="200">
                        </td>
                        <td class="text-center">
                            <span class="badge" id="rate-{{ $student->id }}"
                                  style="background:rgba(139,92,246,.12);color:#6b21a8;font-size:.75rem;">
                                —
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @elseif(request('program_id') && request('subject_id') && request('attendance_date'))
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bi bi-people d-block mb-2 text-muted" style="font-size:2.5rem;opacity:.3;"></i>
                <div class="fw-semibold small text-muted">No students enrolled in this program/batch.</div>
            </div>
        </div>
    @endif
</div>
@endsection

@section('script')
<script>
const SAVE_URL    = '{{ route('admin.attendance.he-subject.save') }}';
const CSRF        = document.querySelector('meta[name="csrf-token"]').content;
const programId   = () => document.getElementById('he-program')?.value;
const batchId     = () => document.getElementById('he-batch')?.value;
const levelId     = () => document.getElementById('he-level')?.value;
const subjectId   = () => document.getElementById('he-subject')?.value;
const attDate     = () => document.querySelector('[name="attendance_date"]')?.value;

function showMsg(msg, type) {
    const el = document.getElementById('ajax-msg');
    el.className = 'alert alert-' + type + ' mx-0 mb-3';
    el.innerHTML = msg;
    el.style.display = '';
    setTimeout(() => el.style.display = 'none', 4000);
}

// Sync active label style
const colorMap = { 1: 'success', 2: 'danger', 3: 'warning', 4: 'info' };
function applyLabel(radio) {
    const labels = radio.closest('td').querySelectorAll('.he-att-label');
    labels.forEach(l => {
        l.style.background = '';
        l.style.borderColor = '';
        l.style.color = '';
        l.style.fontWeight = '';
    });
    const c = colorMap[radio.value] || 'secondary';
    const styles = {
        success: { bg: 'rgba(25,135,84,.12)', border: 'rgba(25,135,84,.5)', color: '#198754' },
        danger:  { bg: 'rgba(220,53,69,.12)', border: 'rgba(220,53,69,.5)', color: '#dc3545' },
        warning: { bg: 'rgba(255,193,7,.18)',  border: 'rgba(255,193,7,.6)',  color: '#856404' },
        info:    { bg: 'rgba(13,202,240,.12)', border: 'rgba(13,202,240,.5)', color: '#087990' },
    };
    const s = styles[c] || {};
    const wrap = radio.closest('.he-att-label');
    wrap.style.background  = s.bg || '';
    wrap.style.borderColor = s.border || '';
    wrap.style.color       = s.color || '';
    wrap.style.fontWeight  = '600';
}

function saveAttendance(studentId, attType, remarks) {
    fetch(SAVE_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({
            student_id: studentId,
            subject_id: subjectId(),
            program_id: programId(),
            batch_id:   batchId() || null,
            level_id:   levelId() || null,
            attendance_date: attDate(),
            attendance_type: attType,
            remarks: remarks || null,
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.message) {
            showMsg(data.message, 'success');
            const rateEl = document.getElementById('rate-' + studentId);
            if (rateEl && data.attendance_rate !== undefined) {
                const at_risk = data.at_risk;
                rateEl.textContent = data.attendance_rate + '%';
                rateEl.style.background = at_risk ? 'rgba(220,53,69,.12)' : 'rgba(25,135,84,.12)';
                rateEl.style.color = at_risk ? '#dc3545' : '#146c43';
            }
        }
    })
    .catch(() => showMsg('Save failed. Please retry.', 'danger'));
}

// Radio change
document.addEventListener('change', e => {
    if (!e.target.classList.contains('he-att-radio')) return;
    applyLabel(e.target);
    const studentId = e.target.dataset.studentId;
    const remarkEl  = document.querySelector(`.he-remark[data-student-id="${studentId}"]`);
    saveAttendance(studentId, e.target.value, remarkEl?.value);
});

// Remarks blur save — only if a type is already selected
document.addEventListener('blur', e => {
    if (!e.target.classList.contains('he-remark')) return;
    const studentId = e.target.dataset.studentId;
    const radio = document.querySelector(`.he-att-radio[data-student-id="${studentId}"]:checked`);
    if (!radio) return;
    saveAttendance(studentId, radio.value, e.target.value);
}, true);

// Mark all
document.querySelectorAll('.mark-all-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const val = btn.dataset.val;
        document.querySelectorAll(`.he-att-radio[value="${val}"]`).forEach(r => {
            r.checked = true;
            applyLabel(r);
            const studentId = r.dataset.studentId;
            const remark = document.querySelector(`.he-remark[data-student-id="${studentId}"]`)?.value;
            saveAttendance(studentId, val, remark);
        });
    });
});

// Apply existing active states on load
document.querySelectorAll('.he-att-radio:checked').forEach(r => applyLabel(r));

// Dynamic batches/levels on program change
function loadBatchesAndLevels(progId) {
    if (!progId) return;
    // Reload the page with the selected program to fetch batches/levels server-side
    const url = new URL(window.location.href);
    url.searchParams.set('program_id', progId);
    url.searchParams.delete('batch_id');
    url.searchParams.delete('level_id');
    url.searchParams.delete('subject_id');
    window.location.href = url.toString();
}

function loadSubjects(levelId) {
    const sel = document.getElementById('he-subject');
    sel.innerHTML = '<option value="">Loading…</option>';
    fetch('/admin/higher-ed/subjects/by-level?level_id=' + levelId)
        .then(r => r.json())
        .then(data => {
            sel.innerHTML = '<option value="">— Select Subject —</option>';
            (data.subjects || []).forEach(s => {
                sel.innerHTML += `<option value="${s.id}">${s.name}${s.code ? ' ('+s.code+')' : ''}</option>`;
            });
        });
}
</script>
@endsection
