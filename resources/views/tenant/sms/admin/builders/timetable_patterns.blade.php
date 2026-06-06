@extends('tenant.sms.layouts.app')
@section('page-title','Timetable Pattern Builder')

@section('content')
<div class="container-fluid py-4">
    <x-alert />
    <div class="row g-4">

        {{-- ── Left: Create / Edit form ── --}}
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-0 fw-bold" id="formTitle">Create Timetable Pattern</h5>
                        <small class="text-muted">Reusable day structures for Normal, Friday, Half-day, Exam schedules.</small>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="cancelEdit" onclick="resetForm()">
                        <i class="bi bi-x-circle me-1"></i>Cancel Edit
                    </button>
                </div>
                <div class="card-body">
                    <form method="POST" id="patternForm" action="{{ route('admin.timetable-patterns.store') }}">
                        @csrf
                        <span id="methodField"></span>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Pattern Name</label>
                                <input name="name" id="fName" class="form-control" required placeholder="e.g. Regular School Day">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Day Type</label>
                                <select name="day_type" id="fDayType" class="form-select">
                                    @foreach(['normal'=>'Normal Day','friday'=>'Friday Schedule','half_day'=>'Half Day','exam'=>'Exam Day'] as $v => $l)
                                        <option value="{{ $v }}">{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end pb-1">
                                <label class="form-check">
                                    <input type="checkbox" name="is_active" id="fActive" value="1" class="form-check-input" checked>
                                    <span class="form-check-label small">Active</span>
                                </label>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Description (optional)</label>
                                <textarea name="description" id="fDesc" class="form-control" rows="2"></textarea>
                            </div>
                        </div>

                        <hr class="my-3">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong class="small">Slots <span class="text-muted fw-normal">(periods + breaks)</span></strong>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="addSlot">
                                <i class="bi bi-plus-circle me-1"></i>Add Slot
                            </button>
                        </div>

                        <div id="slotRows" class="d-flex flex-column gap-2"></div>
                        <input type="hidden" name="slots_json" id="slotsJson">

                        <div class="pt-3 d-flex gap-2">
                            <button class="btn btn-primary" id="submitBtn">
                                <i class="bi bi-floppy-fill me-1"></i>Create Pattern
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ── Right: Saved Patterns ── --}}
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <h5 class="mb-0 fw-bold">Saved Patterns</h5>
                </div>
                <div class="list-group list-group-flush">
                    @forelse($patterns as $pattern)
                    <div class="list-group-item py-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-semibold">{{ $pattern->name }}</div>
                                <div class="small text-muted">
                                    {{ ucfirst(str_replace('_', ' ', $pattern->day_type)) }}
                                    · {{ count($pattern->slots ?? []) }} slots
                                    @unless($pattern->is_active)<span class="badge bg-secondary ms-1">Inactive</span>@endunless
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                {{-- Edit button loads pattern into form --}}
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    onclick="loadEdit({{ $pattern->id }}, {{ json_encode($pattern->name) }}, {{ json_encode($pattern->day_type) }}, {{ json_encode($pattern->description ?? '') }}, {{ (int)$pattern->is_active }}, {{ json_encode($pattern->slots ?? []) }})">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.timetable-patterns.destroy', $pattern) }}"
                                    onsubmit="return confirm('Delete pattern &quot;{{ addslashes($pattern->name) }}&quot;?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="pt-2 d-flex flex-wrap gap-1">
                            @foreach($pattern->slots ?? [] as $slot)
                                <span class="badge {{ $slot['is_break'] ? 'bg-warning text-dark' : 'bg-light text-dark border' }}">
                                    {{ $slot['name'] }} {{ $slot['start_time'] }}–{{ $slot['end_time'] }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    @empty
                    <div class="list-group-item text-muted text-center py-4">No patterns yet. Create one on the left.</div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const rows   = document.getElementById('slotRows');
    const hidden = document.getElementById('slotsJson');
    let slots = [
        { name: 'Period 1', start_time: '09:00', end_time: '09:40', is_break: false },
        { name: 'Break',    start_time: '10:20', end_time: '10:35', is_break: true  },
        { name: 'Period 2', start_time: '10:35', end_time: '11:15', is_break: false },
    ];

    function sync() { hidden.value = JSON.stringify(slots); }

    function render() {
        rows.innerHTML = '';
        slots.forEach((s, i) => rows.insertAdjacentHTML('beforeend', `
            <div class="row g-2 align-items-center border rounded-2 p-2">
                <div class="col-md-3">
                    <input class="form-control form-control-sm" placeholder="Slot name" data-i="${i}" data-k="name" value="${escHtml(s.name)}">
                </div>
                <div class="col-md-2">
                    <input type="time" class="form-control form-control-sm" data-i="${i}" data-k="start_time" value="${s.start_time}">
                </div>
                <div class="col-md-2">
                    <input type="time" class="form-control form-control-sm" data-i="${i}" data-k="end_time" value="${s.end_time}">
                </div>
                <div class="col-md-3 d-flex align-items-center gap-2">
                    <label class="form-check mb-0 small">
                        <input type="checkbox" class="form-check-input" data-i="${i}" data-k="is_break" ${s.is_break ? 'checked' : ''}> Break
                    </label>
                </div>
                <div class="col-md-2 text-end">
                    <button type="button" class="btn btn-outline-danger btn-sm" data-r="${i}">×</button>
                </div>
            </div>`
        ));
        sync();
    }

    function escHtml(v) {
        return String(v ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    rows.addEventListener('input',  updateSlot);
    rows.addEventListener('change', updateSlot);

    function updateSlot(e) {
        const i = e.target.dataset.i, k = e.target.dataset.k;
        if (k !== undefined) {
            slots[i][k] = k === 'is_break' ? e.target.checked : e.target.value;
            sync();
        }
    }

    rows.addEventListener('click', e => {
        if (e.target.dataset.r !== undefined) {
            slots.splice(+e.target.dataset.r, 1);
            render();
        }
    });

    document.getElementById('addSlot').onclick = () => {
        slots.push({ name: 'New slot', start_time: '', end_time: '', is_break: false });
        render();
    };

    render();

    // ── Edit mode ─────────────────────────────────────────────────────────────
    window.loadEdit = function (id, name, dayType, desc, active, patternSlots) {
        document.getElementById('formTitle').textContent  = 'Edit Pattern';
        document.getElementById('submitBtn').textContent  = '✏ Update Pattern';
        document.getElementById('cancelEdit').classList.remove('d-none');

        document.getElementById('fName').value    = name;
        document.getElementById('fDayType').value = dayType;
        document.getElementById('fDesc').value    = desc;
        document.getElementById('fActive').checked = !!active;

        // Switch form to PUT
        const form = document.getElementById('patternForm');
        form.action = '{{ route('admin.timetable-patterns.update', ['pattern' => '__ID__']) }}'.replace('__ID__', id);
        document.getElementById('methodField').innerHTML = '<input type="hidden" name="_method" value="PUT">';

        slots = JSON.parse(JSON.stringify(patternSlots));
        render();

        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    window.resetForm = function () {
        document.getElementById('formTitle').textContent  = 'Create Timetable Pattern';
        document.getElementById('submitBtn').textContent  = 'Create Pattern';
        document.getElementById('cancelEdit').classList.add('d-none');

        const form = document.getElementById('patternForm');
        form.action = '{{ route('admin.timetable-patterns.store') }}';
        document.getElementById('methodField').innerHTML = '';
        form.reset();

        slots = [
            { name: 'Period 1', start_time: '09:00', end_time: '09:40', is_break: false },
            { name: 'Break',    start_time: '10:20', end_time: '10:35', is_break: true  },
        ];
        render();
    };
})();
</script>
@endpush
