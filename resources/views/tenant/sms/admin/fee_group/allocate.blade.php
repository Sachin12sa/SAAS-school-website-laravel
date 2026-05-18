@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .student-row { transition: background .12s; cursor: pointer; }
    .student-row.picked { background: #e8f0fe; }
    .student-row td { vertical-align: middle; }
    #previewBox { display: none; }
    .fee-pill {
        display: inline-flex; align-items: center; gap: .4rem;
        background: #f0f6ff; border: 1px solid #c7d9f8;
        border-radius: .4rem; padding: .3rem .7rem;
        font-size: .8rem; margin: 2px;
    }
    .mode-btn { transition: all .15s; }
    .mode-btn.active { background: var(--bs-primary); color: #fff; border-color: var(--bs-primary); }
</style>
@endsection

@section('content')
<main class="app-main">

    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center py-1">
                <div class="col-sm-6">
                    <h4 class="mb-0 fw-semibold">
                        <i class="bi bi-people-fill me-2 text-primary"></i>Fees Allocation
                    </h4>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <a href="{{ url('admin/fee/list') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back to Fee List
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif
            @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif

            <form action="{{ url('admin/fee_group/allocate') }}" method="POST" id="allocForm">
                @csrf

                {{-- ── MODE TOGGLE (only if HE feature enabled) ──────────── --}}
                @if($heEnabled ?? false)
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="fw-semibold small text-muted me-1">Student Type:</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-primary mode-btn active" id="modeK12Btn"
                                onclick="switchMode('k12')">
                            <i class="bi bi-building me-1"></i>K-12 Students
                        </button>
                        <button type="button" class="btn btn-outline-primary mode-btn" id="modeHEBtn"
                                onclick="switchMode('he')">
                            <i class="bi bi-mortarboard me-1"></i>Higher Education
                        </button>
                    </div>
                    <input type="hidden" name="allocation_mode" id="allocationMode" value="k12">
                </div>
                @endif

                {{-- ── K-12 FILTER CARD ───────────────────────────────────── --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3" id="k12FilterCard">
                    <div class="card-header bg-transparent border-bottom fw-semibold">
                        <i class="bi bi-funnel me-1 text-primary"></i> Filter — K-12
                    </div>
                    <div class="card-body">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                                <select name="class_id" id="classSelect" class="form-select">
                                    <option value="">-- Select Class --</option>
                                    @foreach($getClasses as $cl)
                                        <option value="{{ $cl->id }}" {{ old('class_id') == $cl->id ? 'selected' : '' }}>
                                            {{ $cl->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Section</label>
                                <select name="section_id" id="sectionSelect" class="form-select">
                                    <option value="">All Sections</option>
                                    @foreach($getAllSections as $sec)
                                        <option value="{{ $sec->id }}" data-class="{{ $sec->class_id }}"
                                            style="display:none" {{ old('section_id') == $sec->id ? 'selected' : '' }}>
                                            {{ $sec->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Fee Group <span class="text-danger">*</span></label>
                                <select name="fee_group_id" id="feeGroupSelect" class="form-select" required>
                                    <option value="">-- Select Fee Group --</option>
                                    @foreach($getFeeGroups as $fg)
                                        <option value="{{ $fg->id }}" {{ old('fee_group_id') == $fg->id ? 'selected' : '' }}>
                                            {{ $fg->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-primary w-100" id="k12FilterBtn">
                                    <i class="bi bi-funnel me-1"></i> Filter
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── HE FILTER CARD ─────────────────────────────────────── --}}
                @if($heEnabled ?? false)
                <div class="card border-0 shadow-sm rounded-3 mb-3" id="heFilterCard" style="display:none">
                    <div class="card-header bg-transparent border-bottom fw-semibold">
                        <i class="bi bi-mortarboard me-1 text-primary"></i> Filter — Higher Education
                    </div>
                    <div class="card-body">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Program <span class="text-danger">*</span></label>
                                <select id="heProgramSelect" class="form-select" onchange="loadHEBatchesAndLevels()">
                                    <option value="">-- Select Program --</option>
                                    @foreach($hePrograms as $p)
                                        <option value="{{ $p->id }}">
                                            {{ $p->name }} ({{ ucfirst($p->degree_level) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Batch <span class="text-danger">*</span></label>
                                <select id="heBatchSelect" class="form-select">
                                    <option value="">-- Batch --</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Level / Semester</label>
                                <select id="heLevelSelect" class="form-select">
                                    <option value="">All Levels</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Fee Group <span class="text-danger">*</span></label>
                                <select id="heFeeGroupSelect" class="form-select">
                                    <option value="">-- Select Fee Group --</option>
                                    @foreach($getFeeGroups as $fg)
                                        <option value="{{ $fg->id }}">{{ $fg->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-primary w-100" id="heFilterBtn">
                                    <i class="bi bi-funnel me-1"></i> Filter
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- ── FEE GROUP PREVIEW ─────────────────────────────────── --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3" id="previewBox">
                    <div class="card-header bg-transparent border-bottom small fw-semibold text-muted text-uppercase">
                        <i class="bi bi-eye me-1"></i> Fee Group Contents
                    </div>
                    <div class="card-body" id="previewContent">
                        <p class="text-muted small mb-0">Loading…</p>
                    </div>
                </div>

                {{-- ── STUDENT LIST ─────────────────────────────────────── --}}
                <div class="card border-0 shadow-sm rounded-3 mb-3" id="studentBox" style="display:none;">
                    <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                        <i class="bi bi-people-fill text-primary"></i>
                        <span class="fw-semibold" id="studentBoxTitle">Student List</span>
                        <span class="badge bg-primary ms-1" id="studentCount">0</span>
                        <div class="ms-auto d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectAllStudents(true)">
                                <i class="bi bi-check2-all me-1"></i>Select All
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectAllStudents(false)">
                                <i class="bi bi-x-lg me-1"></i>Clear
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="50" class="text-center">
                                            <input type="checkbox" class="form-check-input" id="checkAllStudents"
                                                onchange="selectAllStudents(this.checked)">
                                        </th>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th id="colNum">Reg. No</th>
                                        <th id="colExtra">Roll</th>
                                        <th>Gender</th>
                                        <th>Mobile</th>
                                    </tr>
                                </thead>
                                <tbody id="studentTableBody">
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            Filter to load students.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ── SAVE BAR ─────────────────────────────────────────── --}}
                <div class="d-flex justify-content-end" id="saveBar" style="display:none!important;">
                    <button type="submit" class="btn btn-success px-4" id="saveBtn">
                        <i class="bi bi-save me-1"></i>
                        <span id="saveTxt">Allocate Fees</span>
                    </button>
                </div>

            </form>
        </div>
    </div>
</main>
@endsection

@section('script')
<script>
    const ALL_STUDENTS = @json($studentsJson);
    const HE_ENABLED   = {{ ($heEnabled ?? false) ? 'true' : 'false' }};
    let currentMode    = 'k12';

    const el = id => document.getElementById(id);

    // ── MODE SWITCH ───────────────────────────────────────────────────────────
    window.switchMode = function(mode) {
        currentMode = mode;
        el('allocationMode').value = mode;

        el('modeK12Btn')?.classList.toggle('active', mode === 'k12');
        el('modeHEBtn')?.classList.toggle('active', mode === 'he');

        el('k12FilterCard').style.display = (mode === 'k12') ? '' : 'none';
        if (el('heFilterCard')) el('heFilterCard').style.display = (mode === 'he') ? '' : 'none';

        // Reset student table on mode switch
        el('studentBox').style.display = 'none';
        el('saveBar').style.cssText = 'display:none!important';
        el('previewBox').style.display = 'none';
        el('studentTableBody').innerHTML =
            '<tr><td colspan="7" class="text-center text-muted py-4">Filter to load students.</td></tr>';

        // Update table headers
        if (mode === 'he') {
            el('colNum').textContent = 'Enrollment No';
            el('colExtra').textContent = 'Symbol No';
            el('studentBoxTitle').textContent = 'Higher Education Students';
        } else {
            el('colNum').textContent = 'Reg. No';
            el('colExtra').textContent = 'Roll';
            el('studentBoxTitle').textContent = 'Student List';
        }
    };

    // ── K-12: SECTION FILTER ──────────────────────────────────────────────────
    el('classSelect').addEventListener('change', function() {
        const clsId = this.value;
        const sec = el('sectionSelect');
        sec.value = '';
        [...sec.options].forEach(opt => {
            if (!opt.value) { opt.style.display = ''; return; }
            opt.style.display = (clsId && opt.dataset.class == clsId) ? '' : 'none';
        });
        el('studentBox').style.display = 'none';
        el('saveBar').style.cssText = 'display:none!important';
    });

    // ── HE: DYNAMIC DROPDOWNS ─────────────────────────────────────────────────
    window.loadHEBatchesAndLevels = function() {
        const programId = el('heProgramSelect').value;
        const batchSel  = el('heBatchSelect');
        const levelSel  = el('heLevelSelect');

        batchSel.innerHTML = '<option value="">Loading…</option>';
        levelSel.innerHTML = '<option value="">All Levels</option>';

        if (!programId) {
            batchSel.innerHTML = '<option value="">-- Batch --</option>';
            return;
        }

        Promise.all([
            fetch(`/admin/fee_group/he-batches?program_id=${programId}`).then(r => r.json()),
            fetch(`/admin/fee_group/he-levels?program_id=${programId}`).then(r => r.json()),
        ]).then(([batches, levels]) => {
            batchSel.innerHTML = '<option value="">-- Select Batch --</option>' +
                batches.map(b => `<option value="${b.id}">${b.name} (${b.start_year})</option>`).join('');
            levelSel.innerHTML = '<option value="">All Levels</option>' +
                levels.map(l => `<option value="${l.id}">${l.label}</option>`).join('');
        });
    };

    // ── FEE GROUP PREVIEW ─────────────────────────────────────────────────────
    function showFeePreview(fgId) {
        if (!fgId) { el('previewBox').style.display = 'none'; return; }
        fetch(`/admin/fee_group/items/${fgId}`)
            .then(r => r.json())
            .then(items => {
                el('previewContent').innerHTML = items.length
                    ? items.map(item =>
                        `<span class="fee-pill">
                            <i class="bi bi-tag-fill text-primary"></i>
                            <strong>${item.fee_type_name}</strong>
                            <span class="text-success fw-semibold">Rs.${parseFloat(item.amount).toFixed(2)}</span>
                            <span class="text-muted">Due: ${item.due_date}</span>
                        </span>`).join('')
                    : '<p class="text-muted small mb-0">This group has no fee types.</p>';
                el('previewBox').style.display = '';
            })
            .catch(() => {
                el('previewContent').innerHTML = '<p class="text-danger small">Failed to load group items.</p>';
                el('previewBox').style.display = '';
            });
    }

    el('feeGroupSelect').addEventListener('change', function() { showFeePreview(this.value); });
    if (el('heFeeGroupSelect')) {
        el('heFeeGroupSelect').addEventListener('change', function() { showFeePreview(this.value); });
    }

    // ── K-12 FILTER BUTTON ────────────────────────────────────────────────────
    el('k12FilterBtn').addEventListener('click', function() {
        const clsId = el('classSelect').value;
        const secId = el('sectionSelect').value;

        if (!clsId)                      { alert('Please select a class.'); return; }
        if (!el('feeGroupSelect').value) { alert('Please select a fee group.'); return; }

        const filtered = ALL_STUDENTS.filter(s => s.cls == clsId && (!secId || s.sec == secId));

        buildStudentTable(filtered, 'k12');
        el('studentBox').style.display = '';
        el('saveBar').style.display = '';
    });

    // ── HE FILTER BUTTON ──────────────────────────────────────────────────────
    if (el('heFilterBtn')) {
        el('heFilterBtn').addEventListener('click', function() {
            const programId = el('heProgramSelect').value;
            const batchId   = el('heBatchSelect').value;
            const levelId   = el('heLevelSelect').value;
            const fgId      = el('heFeeGroupSelect').value;

            if (!programId) { alert('Please select a Program.'); return; }
            if (!batchId)   { alert('Please select a Batch.'); return; }
            if (!fgId)      { alert('Please select a Fee Group.'); return; }

            // Sync fee_group_id (the K-12 hidden select is what the form POSTs)
            el('feeGroupSelect').value = fgId;

            el('studentTableBody').innerHTML =
                '<tr><td colspan="7" class="text-center text-muted py-3">' +
                '<div class="spinner-border spinner-border-sm me-2"></div>Loading students…</td></tr>';
            el('studentBox').style.display = '';

            let url = `/admin/fee_group/he-students?program_id=${programId}&batch_id=${batchId}`;
            if (levelId) url += `&level_id=${levelId}`;

            fetch(url)
                .then(r => r.json())
                .then(students => {
                    buildStudentTable(students, 'he');
                    el('saveBar').style.display = '';
                })
                .catch(() => {
                    el('studentTableBody').innerHTML =
                        '<tr><td colspan="7" class="text-center text-danger py-4">Failed to load students.</td></tr>';
                });
        });
    }

    // ── BUILD STUDENT TABLE ───────────────────────────────────────────────────
    function buildStudentTable(students, mode) {
        el('studentCount').textContent = students.length;
        if (!students.length) {
            el('studentTableBody').innerHTML =
                '<tr><td colspan="7" class="text-center text-muted py-4">No students found for this filter.</td></tr>';
            return;
        }

        let html = '';
        students.forEach((s, i) => {
            const extra = mode === 'he'
                ? (s.symbol || '<span class="text-muted">—</span>')
                : (s.roll   || '<span class="text-muted">—</span>');

            html += `<tr class="student-row" id="srow-${s.id}" onclick="toggleStudent(${s.id})">
                <td class="text-center">
                    <input type="checkbox" name="student_ids[]" value="${s.id}"
                           id="scb-${s.id}" class="form-check-input student-cb"
                           checked onclick="event.stopPropagation(); toggleStudentUI(${s.id}, this.checked)">
                </td>
                <td class="text-muted small">${i + 1}</td>
                <td><span class="fw-semibold">${s.name}</span></td>
                <td class="small">${s.num || '—'}</td>
                <td class="small">${extra}</td>
                <td class="small">${s.gender || '—'}</td>
                <td class="small">${s.mobile || '—'}</td>
            </tr>`;
        });
        el('studentTableBody').innerHTML = html;

        students.forEach(s => el('srow-' + s.id)?.classList.add('picked'));
        updateSaveTxt();
    }

    window.toggleStudent = function(id) {
        const cb = el('scb-' + id);
        cb.checked = !cb.checked;
        toggleStudentUI(id, cb.checked);
    };

    window.toggleStudentUI = function(id, checked) {
        el('srow-' + id)?.classList.toggle('picked', checked);
        updateSaveTxt();
    };

    window.selectAllStudents = function(checked) {
        document.querySelectorAll('.student-cb').forEach(cb => {
            cb.checked = checked;
            el('srow-' + cb.value)?.classList.toggle('picked', checked);
        });
        el('checkAllStudents').checked = checked;
        updateSaveTxt();
    };

    function updateSaveTxt() {
        const n = document.querySelectorAll('.student-cb:checked').length;
        el('saveTxt').textContent = n > 1
            ? `Allocate Fees to ${n} Students`
            : (n === 1 ? 'Allocate Fee to 1 Student' : 'Allocate Fees');
    }

    // ── FORM GUARD ────────────────────────────────────────────────────────────
    el('allocForm').addEventListener('submit', function(e) {
        if (!el('feeGroupSelect').value) {
            e.preventDefault(); alert('Please select a Fee Group.'); return;
        }
        if (!document.querySelectorAll('.student-cb:checked').length) {
            e.preventDefault(); alert('Please select at least one student.'); return;
        }
    });
</script>
@endsection
