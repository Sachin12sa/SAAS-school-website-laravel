@extends('tenant.sms.layouts.app')

@section('content')
    <x-data-table
        title="Program Enrollments"
        :rows="$getRecord"
        :columns="['', '#', 'Student', 'Program', 'Batch', 'Enroll No.', 'Symbol No.', 'Current Level', 'Status', 'Actions']"
        :search-url="route('admin.higher-ed.enrollments.index')"
        :create-url="route('admin.higher-ed.enrollments.create')"
        create-text="Enroll Student"
        create-icon="bi-person-plus-fill"
        create-color="primary"
        :search-fields="[
            ['name' => 'search', 'label' => 'Student Name', 'icon' => 'bi-search', 'placeholder' => 'Search by name…'],
            ['name' => 'symbol', 'label' => 'Symbol No.', 'icon' => 'bi-hash', 'placeholder' => 'Search by symbol no…'],
            ['name' => 'program_id', 'label' => 'Program', 'type' => 'select', 'icon' => 'bi-mortarboard',
             'options' => ['' => 'All Programs'] + $programs->pluck('name','id')->toArray()],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'icon' => 'bi-filter',
             'options' => ['' => 'All', 'active' => 'Active', 'completed' => 'Completed', 'dropped' => 'Dropped', 'transferred' => 'Transferred']],
        ]">

        @forelse($getRecord as $key => $row)
            <tr class="align-middle">
                <td class="ps-4">
                    <input type="checkbox" class="form-check-input he-enroll-check" value="{{ $row->id }}">
                </td>
                <td class="text-muted small">{{ $getRecord->firstItem() + $key }}</td>

                <td>
                    <div class="fw-bold text-dark" style="font-size:.9rem">{{ $row->student?->name }}</div>
                    <div class="text-muted" style="font-size:.75rem">{{ $row->student?->email }}</div>
                </td>

                <td class="small fw-medium">{{ $row->program?->name }}</td>
                <td class="small text-muted">{{ $row->batch?->name }}</td>
                <td class="small text-muted">{{ $row->enrollment_number ?? '—' }}</td>

                <td class="small">
                    @php $currentLevel = $row->levelEnrollments->where('status','enrolled')->last(); @endphp
                    @if($currentLevel?->symbol_number)
                        <span class="badge bg-primary bg-opacity-10 text-primary font-monospace">
                            {{ $currentLevel->symbol_number }}
                        </span>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>

                <td>
                    @if($currentLevel)
                        <span class="badge bg-info bg-opacity-10 text-info">{{ $currentLevel->level?->label }}</span>
                    @else
                        <span class="text-muted small">—</span>
                    @endif
                </td>

                <td>
                    @php $statusColors = ['active'=>['#E1F5EE','#085041'],'completed'=>['#EEF0F2','#495057'],'dropped'=>['#FCEBEB','#A32D2D'],'transferred'=>['#FFF8E1','#7B6100']]; @endphp
                    <span class="badge fw-normal px-2 py-1"
                        style="background:{{ $statusColors[$row->status][0] }};color:{{ $statusColors[$row->status][1] }}">
                        {{ ucfirst($row->status) }}
                    </span>
                </td>

                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('admin.higher-ed.enrollments.show', $row->id) }}" class="btn btn-sm btn-outline-info" title="View">
                            <i class="bi bi-eye-fill"></i>
                        </a>
                        <a href="{{ route('admin.higher-ed.enrollments.edit', $row->id) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil-fill"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="text-center py-5 text-muted">No enrollments found. <a href="{{ route('admin.higher-ed.enrollments.create') }}">Enroll a student</a>.</td>
            </tr>
        @endforelse
    </x-data-table>

    {{-- ── Floating selection bar ──────────────────────────────────────────── --}}
    <div id="he-mass-bar"
         class="position-fixed start-50 translate-middle-x shadow-lg bg-dark text-white rounded-pill px-4 py-2 d-none"
         style="bottom:24px;z-index:1040;">
        <div class="d-flex align-items-center gap-3">
            <span class="small"><strong id="he-mass-count">0</strong> selected</span>
            <button type="button" class="btn btn-sm btn-outline-light" id="he-mass-clear">Clear</button>
            <button type="button" class="btn btn-sm btn-warning fw-semibold" data-bs-toggle="modal" data-bs-target="#heMassEditModal">
                <i class="bi bi-pencil-square me-1"></i>Mass Edit
            </button>
        </div>
    </div>

    {{-- ── Mass-edit modal ─────────────────────────────────────────────────── --}}
    <div class="modal fade" id="heMassEditModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="{{ route('admin.higher-ed.enrollments.mass-update') }}" id="heMassEditForm">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title"><i class="bi bi-pencil-square me-2 text-primary"></i>Mass Edit Enrollments</h5>
                        <div class="text-muted small">Applies to <strong><span id="he-mass-modal-count">0</span></strong> selected enrollment(s). Tick a field to change it.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="he-mass-ids"></div>

                    {{-- Status --}}
                    <div class="d-flex align-items-start gap-3 py-2 border-bottom">
                        <input class="form-check-input mt-2 he-apply" type="checkbox" name="apply_status" value="1" id="he_apply_status" data-targets="he_status">
                        <div class="flex-grow-1">
                            <label class="form-label fw-semibold mb-1" for="he_apply_status">Status</label>
                            <select name="status" id="he_status" class="form-select form-select-sm" disabled>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                                <option value="dropped">Dropped</option>
                                <option value="transferred">Transferred</option>
                            </select>
                        </div>
                    </div>

                    {{-- Enrollment date --}}
                    <div class="d-flex align-items-start gap-3 py-2 border-bottom">
                        <input class="form-check-input mt-2 he-apply" type="checkbox" name="apply_date" value="1" id="he_apply_date" data-targets="he_date">
                        <div class="flex-grow-1">
                            <label class="form-label fw-semibold mb-1" for="he_apply_date">Enrollment Date</label>
                            <input type="date" name="enrollment_date" id="he_date" class="form-control form-control-sm" disabled>
                        </div>
                    </div>

                    {{-- Move to Program / Batch / Section --}}
                    <div class="d-flex align-items-start gap-3 py-2">
                        <input class="form-check-input mt-2 he-apply" type="checkbox" name="apply_placement" value="1" id="he_apply_placement" data-targets="he_program_id,he_batch_id,he_section_id">
                        <div class="flex-grow-1">
                            <label class="form-label fw-semibold mb-1" for="he_apply_placement">Move to Program / Batch / Section</label>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <select name="program_id" id="he_program_id" class="form-select form-select-sm" disabled>
                                        <option value="">— Select Program —</option>
                                        @foreach($programs as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <select name="batch_id" id="he_batch_id" class="form-select form-select-sm" disabled>
                                        <option value="">— Select Batch —</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <select name="he_section_id" id="he_section_id" class="form-select form-select-sm" disabled>
                                        <option value="">— No / clear section —</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-text">Program &amp; batch required; section optional (blank clears it).</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Apply to Selected</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const HE_BATCHES_URL  = '{{ route('admin.higher-ed.api.batches', ':p') }}';
    const HE_SECTIONS_URL = '{{ route('admin.higher-ed.api.sections-for-batch') }}';

    const boxes = () => [...document.querySelectorAll('.he-enroll-check')];
    const selectedIds = () => boxes().filter(b => b.checked).map(b => b.value);
    const bar = document.getElementById('he-mass-bar');

    function sync() {
        const n = selectedIds().length;
        document.getElementById('he-mass-count').textContent = n;
        document.getElementById('he-mass-modal-count').textContent = n;
        bar.classList.toggle('d-none', n === 0);
    }

    document.addEventListener('change', e => {
        if (e.target.classList.contains('he-enroll-check')) sync();
    });
    document.getElementById('he-mass-clear')?.addEventListener('click', () => {
        boxes().forEach(b => b.checked = false); sync();
    });

    // Apply toggles enable/disable their fields.
    document.querySelectorAll('.he-apply').forEach(chk => {
        chk.addEventListener('change', () => {
            (chk.dataset.targets || '').split(',').forEach(id => {
                const el = document.getElementById(id.trim());
                if (el) { el.disabled = !chk.checked; if (!chk.checked) el.value = ''; }
            });
        });
    });

    // Program → batches → sections
    const resetSel = (el, ph) => { if (el) el.innerHTML = '<option value="">' + ph + '</option>'; };
    const programEl = document.getElementById('he_program_id');
    const batchEl   = document.getElementById('he_batch_id');
    const sectionEl = document.getElementById('he_section_id');

    programEl?.addEventListener('change', function () {
        resetSel(batchEl, '— Select Batch —');
        resetSel(sectionEl, '— No / clear section —');
        if (!this.value) return;
        fetch(HE_BATCHES_URL.replace(':p', this.value))
            .then(r => r.json())
            .then(rows => (Array.isArray(rows) ? rows : (rows.batches || [])).forEach(b => {
                const o = document.createElement('option'); o.value = b.id; o.textContent = b.name; batchEl.appendChild(o);
            }));
    });
    batchEl?.addEventListener('change', function () {
        resetSel(sectionEl, '— No / clear section —');
        if (!programEl.value || !this.value) return;
        fetch(HE_SECTIONS_URL + '?program_id=' + programEl.value + '&batch_id=' + this.value)
            .then(r => r.json())
            .then(rows => (rows || []).forEach(s => {
                const o = document.createElement('option'); o.value = s.id; o.textContent = s.name; sectionEl.appendChild(o);
            }));
    });

    // Inject selected ids + require at least one field on submit.
    document.getElementById('heMassEditForm')?.addEventListener('submit', function (e) {
        const ids = selectedIds();
        if (!ids.length) { e.preventDefault(); alert('Select at least one enrollment first.'); return; }
        if (![...document.querySelectorAll('.he-apply')].some(c => c.checked)) {
            e.preventDefault(); alert('Tick at least one field to change.'); return;
        }
        const holder = document.getElementById('he-mass-ids');
        holder.innerHTML = '';
        ids.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
            holder.appendChild(inp);
        });
    });

    sync();
})();
</script>
@endpush
