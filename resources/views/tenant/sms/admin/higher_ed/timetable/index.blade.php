@extends('tenant.sms.layouts.app')
@php $header_title = 'HE Timetable'; @endphp

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-calendar3-week me-2 text-primary"></i>Higher Education Timetable</h4>
            <p class="text-muted small mb-0">Assign lecture schedules per section — select a section below to manage</p>
        </div>
        <a href="{{ url('admin/higher-ed/timetable/view') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-eye me-1"></i>View Timetable
        </a>
    </div>

    <x-alert />

    {{-- Step 1: Select Section --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header py-2">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-funnel me-2 text-primary"></i>Step 1 — Select Section</h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end" id="filter-form">
                <div class="col-md-3">
                    <label class="form-label fw-semibold small text-secondary mb-1">Program</label>
                    <select name="program_id" class="form-select" id="fp-program" onchange="loadLevelsBatches()">
                        <option value="">— Select Program —</option>
                        @foreach($programs as $p)
                            <option value="{{ $p->id }}" {{ ($filters['program_id'] ?? '') == $p->id ? 'selected' : '' }}>
                                {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small text-secondary mb-1">Level / Sem</label>
                    <select name="level_id" class="form-select" id="fp-level" onchange="loadSections()">
                        <option value="">— Program first —</option>
                        @foreach($levels as $lv)
                            <option value="{{ $lv->id }}" {{ ($filters['level_id'] ?? '') == $lv->id ? 'selected' : '' }}>
                                {{ $lv->label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small text-secondary mb-1">Batch</label>
                    <select name="batch_id" class="form-select" id="fp-batch" onchange="loadSections()">
                        <option value="">— Program first —</option>
                        @foreach($batches as $b)
                            <option value="{{ $b->id }}" {{ ($filters['batch_id'] ?? '') == $b->id ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small text-secondary mb-1">Section</label>
                    <select name="section_id" class="form-select" id="fp-section">
                        <option value="">— Select —</option>
                        @foreach($sections as $s)
                            <option value="{{ $s->id }}" {{ ($filters['section_id'] ?? '') == $s->id ? 'selected' : '' }}>
                                {{ $s->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>Load
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if($filters['section_id'] ?? null)
    <div class="row g-4">

        {{-- Step 2: Add entry --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header py-2">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-plus-circle me-2 text-success"></i>Add Lecture</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.higher-ed.timetable.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="he_section_id" value="{{ $filters['section_id'] }}">

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Day <span class="text-danger">*</span></label>
                            <select name="week_id" class="form-select" required>
                                <option value="">— Select Day —</option>
                                @foreach($weeks as $w)
                                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Subject <span class="text-danger">*</span></label>
                            <select name="subject_id" class="form-select" required>
                                <option value="">— Select Subject —</option>
                                @foreach($subjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                @endforeach
                            </select>
                            @if($subjects->isEmpty())
                                <div class="form-text text-warning">No subjects assigned to this program level.
                                    <a href="{{ url('admin/higher-ed/programs') }}">Assign subjects →</a>
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Teacher <span class="text-danger">*</span></label>
                            <select name="teacher_id" class="form-select" required>
                                <option value="">— Select Teacher —</option>
                                @foreach($teachers as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }} {{ $t->last_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Start Time <span class="text-danger">*</span></label>
                                <input type="time" name="start_time" class="form-control" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small">End Time <span class="text-danger">*</span></label>
                                <input type="time" name="end_time" class="form-control" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Room / Hall</label>
                            <input type="text" name="room" class="form-control" placeholder="e.g. Room 201, Lab A">
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-plus-circle me-2"></i>Add to Timetable
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Step 3: View current timetable --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header py-2 d-flex justify-content-between">
                    <h6 class="mb-0 fw-semibold"><i class="bi bi-table me-2 text-primary"></i>Current Schedule</h6>
                    <a href="{{ url('admin/higher-ed/timetable/view?section_id='.$filters['section_id']) }}"
                       class="btn btn-sm btn-outline-primary" target="_blank">
                        <i class="bi bi-printer me-1"></i>Print View
                    </a>
                </div>
                <div class="card-body p-0">
                    @forelse($timetable as $day => $entries)
                        <div class="px-3 py-2 bg-light border-bottom fw-semibold small text-secondary">
                            <i class="bi bi-calendar-day me-2"></i>{{ $day }}
                        </div>
                        @foreach($entries as $e)
                        <div class="d-flex align-items-center px-3 py-2 border-bottom gap-3">
                            <div class="text-muted small text-center" style="min-width:90px">
                                <i class="bi bi-clock me-1"></i>
                                {{ substr($e->start_time,0,5) }} – {{ substr($e->end_time,0,5) }}
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold small">{{ $e->subject_name }}</div>
                                <div class="text-muted" style="font-size:.75rem">
                                    <i class="bi bi-person-video3 me-1"></i>{{ $e->teacher_name }}
                                    @if($e->room)
                                        · <i class="bi bi-geo-alt me-1"></i>{{ $e->room }}
                                    @endif
                                </div>
                            </div>
                            <form action="{{ route('admin.higher-ed.timetable.destroy', $e->id) }}" method="POST"
                                  onsubmit="return confirm('Remove this lecture?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger rounded-2">
                                    <i class="bi bi-trash3-fill"></i>
                                </button>
                            </form>
                        </div>
                        @endforeach
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                            No schedule entries yet. Add lectures using the form on the left.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @else
    <div class="text-center py-5 text-muted">
        <i class="bi bi-calendar3-week d-block mb-3" style="font-size:3rem;opacity:.25"></i>
        <h6 class="fw-semibold">Select a Program → Level → Batch → Section above</h6>
        <p class="small">Each section gets its own lecture timetable — teachers, subjects, days, and times.</p>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
function loadLevelsBatches() {
    const pid    = document.getElementById('fp-program').value;
    const levelS = document.getElementById('fp-level');
    const batchS = document.getElementById('fp-batch');
    const sectS  = document.getElementById('fp-section');

    levelS.innerHTML = '<option value="">Loading…</option>';
    batchS.innerHTML = '<option value="">Loading…</option>';
    sectS.innerHTML  = '<option value="">— Select —</option>';

    if (!pid) return;

    fetch(`/admin/higher-ed/api/levels-for-program/${pid}`)
        .then(r => r.json())
        .then(data => {
            levelS.innerHTML = '<option value="">— Select Level —</option>';
            data.forEach(lv => levelS.innerHTML += `<option value="${lv.id}">${lv.label}</option>`);
        });

    fetch(`/admin/higher-ed/api/batches-for-program/${pid}`)
        .then(r => r.json())
        .then(data => {
            batchS.innerHTML = '<option value="">— Select Batch —</option>';
            data.forEach(b => batchS.innerHTML += `<option value="${b.id}">${b.name}</option>`);
        });
}

function loadSections() {
    const pid   = document.getElementById('fp-program').value;
    const lvId  = document.getElementById('fp-level').value;
    const btId  = document.getElementById('fp-batch').value;
    const sectS = document.getElementById('fp-section');

    if (!pid || !lvId || !btId) return;

    sectS.innerHTML = '<option value="">Loading…</option>';
    fetch(`/admin/higher-ed/api/sections?program_id=${pid}&level_id=${lvId}&batch_id=${btId}`)
        .then(r => r.json())
        .then(data => {
            sectS.innerHTML = '<option value="">— Select Section —</option>';
            data.forEach(s => sectS.innerHTML += `<option value="${s.id}">${s.name}</option>`);
        });
}
</script>
@endpush
