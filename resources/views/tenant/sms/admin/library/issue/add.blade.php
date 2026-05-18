@extends('tenant.sms.layouts.app')
@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <x-page-header title="Issue Book" :breadcrumbs="[
            ['label' => 'Issues', 'url' => url('admin/library/issue/list')],
            ['label' => 'Issue Book', 'url' => '#'],
        ]" />
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <x-alert />

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-0 pt-4 pb-2 px-4">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-book-half text-success me-2"></i>Issue Book to Member
                        </h6>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <form action="{{ url('admin/library/issue/add') }}" method="POST">
                            @csrf

                            {{-- BOOK --}}
                            <div class="mb-4">
                                <label class="form-label fw-semibold small">
                                    <i class="bi bi-book me-1 text-success"></i>Book <span class="text-danger">*</span>
                                </label>
                                <select name="book_id" id="book_select" class="form-select @error('book_id') is-invalid @enderror" required>
                                    <option value="">— Select Available Book —</option>
                                    @foreach ($getBooks as $book)
                                        <option value="{{ $book->id }}" {{ old('book_id') == $book->id ? 'selected' : '' }}>
                                            {{ $book->title }} — {{ $book->author }}
                                            ({{ $book->available }} avail.{{ $book->fine_per_day > 0 ? ', Rs.'.$book->fine_per_day.'/day' : '' }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('book_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- MEMBER —— split into tabs: K-12 Students / HE Students / Teachers --}}
                            <div class="mb-4">
                                <label class="form-label fw-semibold small">
                                    <i class="bi bi-person-badge me-1 text-success"></i>Member <span class="text-danger">*</span>
                                </label>

                                {{-- Tab buttons --}}
                                <div class="d-flex gap-2 mb-2 flex-wrap">
                                    <button type="button" class="btn btn-sm btn-success member-tab-btn active" data-target="students-tab">
                                        <i class="bi bi-building me-1"></i>K-12 Students ({{ $k12Students->count() }})
                                    </button>
                                    @if($heEnabled && $heStudents->isNotEmpty())
                                    <button type="button" class="btn btn-sm btn-outline-secondary member-tab-btn" data-target="he-students-tab">
                                        <i class="bi bi-mortarboard-fill me-1"></i>HE Students ({{ $heStudents->count() }})
                                    </button>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-outline-secondary member-tab-btn" data-target="teachers-tab">
                                        <i class="bi bi-person-workspace me-1"></i>Teachers ({{ $teachers->count() }})
                                    </button>
                                </div>

                                {{-- Hidden actual field --}}
                                <input type="hidden" name="member_id" id="member_id" value="{{ old('member_id') }}" required>

                                {{-- Search --}}
                                <div class="input-group mb-2">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted" style="font-size:.8rem;"></i></span>
                                    <input type="text" id="member_search" class="form-control border-start-0 ps-0"
                                           placeholder="Search by name or admission number…" style="font-size:.88rem;">
                                </div>

                                {{-- K-12 Student list --}}
                                <div id="students-tab" class="member-tab">
                                    <div class="member-list border rounded-3" style="max-height:220px;overflow-y:auto;">
                                        @forelse($k12Students as $m)
                                            <label class="member-row d-flex align-items-center px-3 py-2 border-bottom cursor-pointer"
                                                   data-name="{{ strtolower($m->name.' '.$m->last_name) }}"
                                                   data-adm="{{ strtolower($m->admission_number ?? '') }}"
                                                   style="cursor:pointer;transition:background .12s;">
                                                <input type="radio" name="_member_radio" class="member-radio me-3"
                                                       value="{{ $m->id }}" {{ old('member_id') == $m->id ? 'checked' : '' }}>
                                                <div class="flex-grow-1">
                                                    <div class="fw-semibold" style="font-size:.88rem;">{{ $m->name }} {{ $m->last_name }}</div>
                                                    @if($m->admission_number)
                                                        <div class="text-muted" style="font-size:.76rem;">Adm: {{ $m->admission_number }}</div>
                                                    @endif
                                                </div>
                                                <span class="badge bg-success bg-opacity-10 text-success" style="font-size:.7rem;">K-12</span>
                                            </label>
                                        @empty
                                            <div class="text-center text-muted py-4 small">
                                                <i class="bi bi-people d-block mb-1" style="font-size:1.4rem;opacity:.4;"></i>
                                                No K-12 students found. <a href="{{ route('admin.students.create') }}" class="text-success">Add student</a>
                                            </div>
                                        @endforelse
                                    </div>
                                    <div class="text-muted small mt-1 ps-1" id="no-match-students" style="display:none;">No match found.</div>
                                </div>

                                {{-- HE Student list --}}
                                @if($heEnabled && $heStudents->isNotEmpty())
                                <div id="he-students-tab" class="member-tab" style="display:none;">
                                    <div class="member-list border rounded-3" style="max-height:220px;overflow-y:auto;">
                                        @foreach($heStudents as $m)
                                            <label class="member-row d-flex align-items-center px-3 py-2 border-bottom cursor-pointer"
                                                   data-name="{{ strtolower($m->name.' '.$m->last_name) }}"
                                                   data-adm="{{ strtolower($m->admission_number ?? '') }}"
                                                   style="cursor:pointer;transition:background .12s;">
                                                <input type="radio" name="_member_radio" class="member-radio me-3"
                                                       value="{{ $m->id }}" {{ old('member_id') == $m->id ? 'checked' : '' }}>
                                                <div class="flex-grow-1">
                                                    <div class="fw-semibold" style="font-size:.88rem;">{{ $m->name }} {{ $m->last_name }}</div>
                                                    @if($m->admission_number)
                                                        <div class="text-muted" style="font-size:.76rem;">Adm: {{ $m->admission_number }}</div>
                                                    @endif
                                                </div>
                                                <span class="badge px-2" style="background:rgba(139,92,246,.12);color:#8b5cf6;font-size:.7rem;">
                                                    <i class="bi bi-mortarboard-fill me-1"></i>HE
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="text-muted small mt-1 ps-1" id="no-match-he-students" style="display:none;">No match found.</div>
                                </div>
                                @endif

                                {{-- Teacher list --}}
                                <div id="teachers-tab" class="member-tab" style="display:none;">
                                    <div class="member-list border rounded-3" style="max-height:220px;overflow-y:auto;">
                                        @forelse($teachers as $m)
                                            <label class="member-row d-flex align-items-center px-3 py-2 border-bottom cursor-pointer"
                                                   data-name="{{ strtolower($m->name.' '.$m->last_name) }}"
                                                   data-adm=""
                                                   style="cursor:pointer;transition:background .12s;">
                                                <input type="radio" name="_member_radio" class="member-radio me-3"
                                                       value="{{ $m->id }}" {{ old('member_id') == $m->id ? 'checked' : '' }}>
                                                <div class="flex-grow-1">
                                                    <div class="fw-semibold" style="font-size:.88rem;">{{ $m->name }} {{ $m->last_name }}</div>
                                                    <div class="text-muted" style="font-size:.76rem;">Teacher / Staff</div>
                                                </div>
                                                <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size:.7rem;">Teacher</span>
                                            </label>
                                        @empty
                                            <div class="text-center text-muted py-4 small">
                                                <i class="bi bi-person-workspace d-block mb-1" style="font-size:1.4rem;opacity:.4;"></i>
                                                No teachers found.
                                            </div>
                                        @endforelse
                                    </div>
                                    <div class="text-muted small mt-1 ps-1" id="no-match-teachers" style="display:none;">No match found.</div>
                                </div>

                                @error('member_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror

                                {{-- Selected member display --}}
                                <div id="selected-member-info" class="mt-2 px-3 py-2 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25" style="display:none;">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span class="fw-semibold small text-success" id="selected-member-name"></span>
                                </div>
                            </div>

                            {{-- DATES --}}
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        <i class="bi bi-calendar-check me-1 text-success"></i>Issue Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" name="issue_date"
                                           class="form-control @error('issue_date') is-invalid @enderror"
                                           value="{{ old('issue_date', date('Y-m-d')) }}" required>
                                    @error('issue_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        <i class="bi bi-calendar-x me-1 text-danger"></i>Due Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" name="due_date"
                                           class="form-control @error('due_date') is-invalid @enderror"
                                           value="{{ old('due_date', date('Y-m-d', strtotime('+14 days'))) }}" required>
                                    @error('due_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            {{-- FINE + NOTE --}}
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">
                                        <i class="bi bi-cash me-1 text-warning"></i>Fine Per Day (Rs.)
                                    </label>
                                    <input type="number" name="fine_per_day" class="form-control"
                                           value="{{ old('fine_per_day', 0) }}" min="0" id="fine_per_day">
                                    <div class="form-text">Leave 0 to use book's default rate.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Note</label>
                                    <input type="text" name="note" class="form-control"
                                           value="{{ old('note') }}" placeholder="Optional note">
                                </div>
                            </div>

                            {{-- ACTIONS --}}
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success px-4">
                                    <i class="bi bi-check-circle me-2"></i>Issue Book
                                </button>
                                <a href="{{ url('admin/library/issue/list') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
// ── Tab switching ─────────────────────────────────────────────────────────────
document.querySelectorAll('.member-tab-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.member-tab-btn').forEach(b => {
            b.classList.remove('btn-success');
            b.classList.add('btn-outline-secondary');
        });
        this.classList.remove('btn-outline-secondary');
        this.classList.add('btn-success');

        document.querySelectorAll('.member-tab').forEach(t => t.style.display = 'none');
        document.getElementById(this.dataset.target).style.display = 'block';

        // Clear search
        document.getElementById('member_search').value = '';
        filterMembers('');
    });
});

// ── Member row hover + select ─────────────────────────────────────────────────
document.querySelectorAll('.member-row').forEach(row => {
    row.addEventListener('mouseenter', () => row.style.background = '#f0faf4');
    row.addEventListener('mouseleave', () => {
        row.style.background = row.querySelector('.member-radio').checked ? '#e8f5e9' : '';
    });
});

document.querySelectorAll('.member-radio').forEach(radio => {
    radio.addEventListener('change', function () {
        document.getElementById('member_id').value = this.value;
        const label = this.closest('.member-row');
        const name  = label.querySelector('.fw-semibold').textContent.trim();

        // Highlight selected row
        document.querySelectorAll('.member-row').forEach(r => r.style.background = '');
        label.style.background = '#e8f5e9';

        // Show info bar
        document.getElementById('selected-member-name').textContent = name;
        document.getElementById('selected-member-info').style.display = 'block';
    });
});

// Pre-select from old() value
const preSelected = document.querySelector('.member-radio:checked');
if (preSelected) {
    preSelected.dispatchEvent(new Event('change'));
}

// ── Live search ───────────────────────────────────────────────────────────────
function filterMembers(query) {
    const activeTab = document.querySelector('.member-tab:not([style*="display: none"])') ||
                      document.getElementById('students-tab');
    const rows = activeTab.querySelectorAll('.member-row');
    let visible = 0;

    rows.forEach(row => {
        const name = row.dataset.name || '';
        const adm  = row.dataset.adm  || '';
        const match = !query || name.includes(query) || adm.includes(query);
        row.style.display = match ? '' : 'none';
        if (match) visible++;
    });

    const noMatchMap = {
        'students-tab': 'no-match-students',
        'he-students-tab': 'no-match-he-students',
        'teachers-tab': 'no-match-teachers',
    };
    const noMatch = document.getElementById(noMatchMap[activeTab.id] || 'no-match-students');
    if (noMatch) noMatch.style.display = (visible === 0 && query) ? 'block' : 'none';
}

document.getElementById('member_search').addEventListener('input', function () {
    filterMembers(this.value.trim().toLowerCase());
});

// ── Book fine auto-fill ───────────────────────────────────────────────────────
// Extract fine rate from option text and pre-fill if 0
document.getElementById('book_select').addEventListener('change', function () {
    const text  = this.options[this.selectedIndex]?.text || '';
    const match = text.match(/Rs\.(\d+)\/day/);
    const fine  = document.getElementById('fine_per_day');
    if (match && fine.value == '0') fine.value = match[1];
    else if (!match) fine.value = 0;
});
</script>
@endsection
