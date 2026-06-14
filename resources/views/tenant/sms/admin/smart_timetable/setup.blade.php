@extends('tenant.sms.layouts.app')

@php $header_title = 'Smart Timetable Setup'; @endphp

@section('style')
    @include('tenant.sms.admin.smart_timetable._styles')
@endsection

@section('content')
<div class="container-fluid py-3 smart-tt">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="bi bi-calendar2-range-fill text-primary me-2"></i>Smart Timetable Setup</h4>
            <p class="text-muted small mb-0">Configure rooms, operating days and reusable periods for conflict-aware scheduling.</p>
        </div>
        @if(tenant()?->hasFeature('schedule_substitution'))
            <a href="{{ route('admin.smart-timetable.substitutions') }}" class="btn btn-outline-primary stable-action">
                <i class="bi bi-person-plus-fill me-1"></i>Substitution
            </a>
        @endif
    </div>

    <x-alert />

    <div class="row g-3">
        <div class="col-xl-4">
            <form method="POST" action="{{ route('admin.smart-timetable.classrooms.store') }}">
                @csrf
                <x-ui.panel title="Add Classroom" icon="bi-door-open-fill">
                    <div class="panel-body">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input name="name" class="form-control" required placeholder="Grade 5 Room / Computer Lab">
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label">Code</label>
                            <input name="code" class="form-control" placeholder="LAB-1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Capacity</label>
                            <input name="capacity" type="number" min="1" class="form-control">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-select" required>
                            <option value="regular">Regular Room</option>
                            <option value="lab">Lab</option>
                            <option value="library">Library</option>
                            <option value="av_room">AV Room</option>
                            <option value="sports">Sports</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="d-flex gap-4 mt-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" name="is_shared" value="1" type="checkbox" id="roomShared">
                            <label class="form-check-label" for="roomShared">Shared</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" name="is_active" value="1" type="checkbox" id="roomActive" checked>
                            <label class="form-check-label" for="roomActive">Active</label>
                        </div>
                    </div>
                    <button class="btn btn-primary w-100 mt-3 stable-action"><i class="bi bi-save me-1"></i>Save Classroom</button>
                    </div>
                </x-ui.panel>
            </form>
        </div>

        <div class="col-xl-8">
            <x-ui.panel title="Classrooms" icon="bi-buildings-fill" class="h-100">
                <div class="panel-body pb-2 d-flex align-items-center gap-2">
                    <div class="position-relative flex-grow-1">
                        <i class="bi bi-search position-absolute text-muted" style="left:12px;top:50%;transform:translateY(-50%);"></i>
                        <input type="search" id="roomSearch" class="form-control ps-5" placeholder="Search rooms by name, code or type…">
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary border" id="roomCount">{{ $classrooms->count() }}</span>
                </div>
                <div class="table-responsive" style="max-height:460px;overflow-y:auto;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light" style="position:sticky;top:0;z-index:2;"><tr><th class="ps-3">Room</th><th>Type</th><th>Capacity</th><th>Use</th><th>Status</th><th class="text-end pe-3">Action</th></tr></thead>
                        <tbody id="roomTableBody">
                        @forelse($classrooms as $room)
                            <tr data-search="{{ strtolower($room->name.' '.($room->code ?? '').' '.str_replace('_', ' ', $room->type)) }}">
                                <td class="ps-3 fw-semibold">{{ $room->name }}<div class="text-muted small">{{ $room->code ?: '-' }}</div></td>
                                <td class="text-capitalize">{{ str_replace('_', ' ', $room->type) }}</td>
                                <td>{{ $room->capacity ?: '-' }}</td>
                                <td>{{ $room->is_shared ? 'Shared' : 'Dedicated' }}</td>
                                <td><span class="badge {{ $room->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $room->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="text-end pe-3">
                                    <form method="POST" action="{{ route('admin.smart-timetable.classrooms.destroy', $room) }}" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-secondary stable-action" title="Disable"><i class="bi bi-slash-circle"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No classrooms configured.</td></tr>
                        @endforelse
                            <tr id="roomNoMatch" class="d-none"><td colspan="6" class="text-center text-muted py-4">No rooms match your search.</td></tr>
                        </tbody>
                    </table>
                </div>
            </x-ui.panel>
        </div>

        <div class="col-xl-6">
            <form method="POST" action="{{ route('admin.smart-timetable.operating-days.save') }}">
                @csrf
                <x-ui.panel title="Operating Days" icon="bi-calendar-week-fill" icon-class="text-success">
                    <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-3">Day</th><th>Active</th><th>Start</th><th>End</th><th>Label</th></tr></thead>
                        <tbody>
                        @foreach($weeks as $index => $week)
                            @php $day = $operatingDays[$week->id] ?? null; @endphp
                            <tr>
                                <td class="ps-3 fw-semibold">
                                    {{ $week->name }}
                                    <input type="hidden" name="days[{{ $index }}][week_id]" value="{{ $week->id }}">
                                </td>
                                <td><input type="checkbox" class="form-check-input" name="days[{{ $index }}][is_active]" value="1" @checked($day?->is_active ?? ! in_array($week->name, ['Saturday']))></td>
                                <td><input type="time" class="form-control form-control-sm" name="days[{{ $index }}][start_time]" value="{{ $day?->start_time ?? '09:00' }}"></td>
                                <td><input type="time" class="form-control form-control-sm" name="days[{{ $index }}][end_time]" value="{{ $day?->end_time ?? '16:00' }}"></td>
                                <td><input class="form-control form-control-sm" name="days[{{ $index }}][label]" value="{{ $day?->label }}"></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    </div>
                    <div class="panel-body pt-3"><button class="btn btn-success stable-action"><i class="bi bi-save me-1"></i>Save Operating Days</button></div>
                </x-ui.panel>
            </form>
        </div>

        <div class="col-xl-6">
            <x-ui.panel title="Time Slots" icon="bi-clock-history" icon-class="text-warning">
                <div class="panel-body border-bottom">
                    <form method="POST" action="{{ route('admin.smart-timetable.time-slots.generate') }}"
                          onsubmit="return confirm('Generate a standard Nepali school timetable (45-min periods + two 10-min breaks + a 30-min Tiffin break) from your saved operating hours? Existing periods with the same names are updated.');"
                          class="mb-3">
                        @csrf
                        <button class="btn btn-warning w-100 stable-action">
                            <i class="bi bi-magic me-1"></i>Generate basic timetable from operating hours
                        </button>
                        <div class="form-text">Builds Period 1…N with two 10-min breaks and a 30-min Tiffin break, from your active Operating Days. Editing a period's time auto-shifts the periods after it. Save Operating Days first to use custom hours.</div>
                    </form>
                    <form method="POST" action="{{ route('admin.smart-timetable.time-slots.store') }}" class="row g-2 align-items-end js-ajax-form">
                        @csrf
                        <div class="col-12"><div class="alert alert-danger d-none js-form-errors mb-0"></div></div>
                        <div class="col-md-3"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name') }}" placeholder="Period 1" required></div>
                        <div class="col-md-2">
                            <label class="form-label">Day Type</label>
                            <select name="day_type" class="form-select" required>
                                <option value="normal" @selected(old('day_type') === 'normal')>Normal</option>
                                <option value="friday" @selected(old('day_type') === 'friday')>Friday</option>
                                <option value="exam" @selected(old('day_type') === 'exam')>Exam</option>
                            </select>
                        </div>
                        <div class="col-md-2"><label class="form-label">Start</label><input type="time" name="start_time" class="form-control" value="{{ old('start_time') }}" required></div>
                        <div class="col-md-2"><label class="form-label">End</label><input type="time" name="end_time" class="form-control" value="{{ old('end_time') }}" required></div>
                        <div class="col-md-1"><label class="form-label">Order</label><input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}" min="0"></div>
                        <div class="col-md-1"><div class="form-check"><input class="form-check-input" name="is_break" value="1" type="checkbox" id="slotBreak" @checked(old('is_break'))><label class="form-check-label" for="slotBreak">Break</label></div></div>
                        <div class="col-md-1"><button class="btn btn-warning stable-action"><i class="bi bi-plus"></i></button></div>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-3">Slot</th><th>Day Type</th><th>Time</th><th>Type</th><th>Status</th><th class="text-end pe-3">Action</th></tr></thead>
                        <tbody>
                        @forelse($timeSlots as $slot)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $slot->name }}</td>
                                <td class="text-capitalize">{{ $slot->day_type ?? 'normal' }}</td>
                                <td>{{ substr($slot->start_time, 0, 5) }} - {{ substr($slot->end_time, 0, 5) }}</td>
                                <td>{{ $slot->is_break ? 'Break' : 'Teaching' }}</td>
                                <td><span class="badge {{ $slot->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $slot->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="text-end pe-3">
                                    <button class="btn btn-sm btn-outline-primary stable-action" type="button" data-bs-toggle="collapse" data-bs-target="#slotEdit{{ $slot->id }}" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.smart-timetable.time-slots.destroy', $slot) }}" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-secondary stable-action" title="{{ $slot->is_active ? 'Make inactive' : 'Make active' }}">
                                            <i class="bi {{ $slot->is_active ? 'bi-slash-circle' : 'bi-check2-circle' }}"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="collapse" id="slotEdit{{ $slot->id }}">
                                <td colspan="6" class="bg-body-tertiary">
                                    <form method="POST" action="{{ route('admin.smart-timetable.time-slots.update', $slot) }}" class="row g-2 align-items-end js-ajax-form">
                                        @csrf @method('PUT')
                                        <div class="col-12"><div class="alert alert-danger d-none js-form-errors mb-0"></div></div>
                                        <div class="col-md-3"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ $slot->name }}" required></div>
                                        <div class="col-md-2">
                                            <label class="form-label">Day Type</label>
                                            <select name="day_type" class="form-select" required>
                                                <option value="normal" @selected(($slot->day_type ?? 'normal') === 'normal')>Normal</option>
                                                <option value="friday" @selected($slot->day_type === 'friday')>Friday</option>
                                                <option value="exam" @selected($slot->day_type === 'exam')>Exam</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2"><label class="form-label">Start</label><input type="time" name="start_time" class="form-control" value="{{ substr($slot->start_time, 0, 5) }}" required></div>
                                        <div class="col-md-2"><label class="form-label">End</label><input type="time" name="end_time" class="form-control" value="{{ substr($slot->end_time, 0, 5) }}" required></div>
                                        <div class="col-md-1"><label class="form-label">Order</label><input type="number" name="sort_order" class="form-control" value="{{ $slot->sort_order }}" min="0"></div>
                                        <div class="col-md-1"><div class="form-check"><input class="form-check-input" name="is_break" value="1" type="checkbox" id="slotBreakEdit{{ $slot->id }}" @checked($slot->is_break)><label class="form-check-label" for="slotBreakEdit{{ $slot->id }}">Break</label></div></div>
                                        <div class="col-md-1"><div class="form-check"><input type="hidden" name="is_active" value="0"><input class="form-check-input" name="is_active" value="1" type="checkbox" id="slotActiveEdit{{ $slot->id }}" @checked($slot->is_active)><label class="form-check-label" for="slotActiveEdit{{ $slot->id }}">Active</label></div></div>
                                        <div class="col-md-1"><button class="btn btn-primary stable-action"><i class="bi bi-save"></i></button></div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No time slots configured.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.panel>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.js-ajax-form').forEach(form => {
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const errorBox = form.querySelector('.js-form-errors');
        if (errorBox) {
            errorBox.classList.add('d-none');
            errorBox.innerHTML = '';
        }

        const submitButton = form.querySelector('button[type="submit"], button:not([type])');
        if (submitButton) submitButton.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            });

            if (response.status === 422) {
                const data = await response.json();
                const messages = Object.values(data.errors || {}).flat();
                if (errorBox) {
                    errorBox.innerHTML = messages.map(message => `<div>${message}</div>`).join('');
                    errorBox.classList.remove('d-none');
                }
                return;
            }

            if (!response.ok) {
                throw new Error('Request failed');
            }

            window.location.reload();
        } catch (error) {
            if (errorBox) {
                errorBox.textContent = 'Something went wrong. Please check the form and try again.';
                errorBox.classList.remove('d-none');
            }
        } finally {
            if (submitButton) submitButton.disabled = false;
        }
    });
});

// Classroom live search
(function () {
    const search = document.getElementById('roomSearch');
    if (!search) return;
    const rows = [...document.querySelectorAll('#roomTableBody tr[data-search]')];
    const noMatch = document.getElementById('roomNoMatch');
    const count = document.getElementById('roomCount');
    search.addEventListener('input', function () {
        const term = this.value.trim().toLowerCase();
        let shown = 0;
        rows.forEach(r => {
            const hit = !term || r.dataset.search.indexOf(term) !== -1;
            r.classList.toggle('d-none', !hit);
            if (hit) shown++;
        });
        if (noMatch) noMatch.classList.toggle('d-none', shown !== 0);
        if (count) count.textContent = shown;
    });
})();
</script>
@endpush
