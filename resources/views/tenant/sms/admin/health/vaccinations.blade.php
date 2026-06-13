@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.health._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-shield-plus text-success me-2"></i>Vaccination Records</h4>
    <p class="text-muted small mb-0">Track vaccines given, pending, overdue, and upcoming due dates.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

<div class="row g-4">
    {{-- Add Vaccination --}}
    <div class="col-lg-4">
        <div class="health-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-plus-circle me-1"></i>Add Vaccination Record</h6></div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.health.vaccinations.store') }}">@csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Person Type *</label>
                        <select name="person_type" class="form-select" id="vaccPersonType" required>
                            <option value="student">Student</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Person *</label>
                        <select name="person_id" class="form-select" id="vaccPersonSelect" required>
                            <option value="">— Select —</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Vaccine Name *</label>
                        <input type="text" name="vaccine_name" class="form-control" required list="vaccineList" placeholder="e.g. BCG, MMR, Hepatitis B">
                        <datalist id="vaccineList">
                            @foreach(['BCG', 'OPV', 'DPT', 'Hepatitis B', 'MMR', 'Typhoid', 'Influenza', 'HPV', 'COVID-19', 'Meningococcal'] as $v)
                                <option value="{{ $v }}">
                            @endforeach
                        </datalist>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Dose No.</label>
                            <input type="number" name="dose_number" class="form-control" value="1" min="1">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Dose Label</label>
                            <input type="text" name="dose_label" class="form-control" placeholder="e.g. 1st, Booster">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Administered Date</label>
                        <input type="date" name="administered_date" class="form-control">
                        <div class="form-text">Leave blank to log as pending.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Administered By</label>
                        <input type="text" name="administered_by" class="form-control" placeholder="Doctor/Nurse name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Batch No.</label>
                        <input type="text" name="batch_no" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Next Due Date</label>
                        <input type="date" name="next_due_date" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <button class="btn btn-success w-100 fw-semibold"><i class="bi bi-shield-check me-1"></i>Save Record</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Records --}}
    <div class="col-lg-8">
        {{-- Filters --}}
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <select name="person_type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="student" {{ request('person_type') == 'student' ? 'selected' : '' }}>Students</option>
                    <option value="staff" {{ request('person_type') == 'staff' ? 'selected' : '' }}>Staff</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="given" {{ request('status') == 'given' ? 'selected' : '' }}>Given</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>Overdue</option>
                    <option value="due_soon" {{ request('status') == 'due_soon' ? 'selected' : '' }}>Due Soon (30d)</option>
                    <option value="skipped" {{ request('status') == 'skipped' ? 'selected' : '' }}>Skipped</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="vaccine_name" class="form-control form-control-sm" placeholder="Vaccine name..." value="{{ request('vaccine_name') }}">
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-outline-success">Filter</button>
                <a href="{{ route('admin.health.vaccinations') }}" class="btn btn-sm btn-outline-secondary ms-1">Clear</a>
            </div>
        </form>

        <div class="health-panel">
            <div class="panel-head">
                <h6 class="panel-title"><i class="bi bi-list-ul me-1"></i>Records</h6>
                <span class="badge bg-success">{{ $records->total() }}</span>
            </div>
            <div class="panel-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mini-table mb-0">
                        <thead><tr>
                            <th class="ps-3">Person</th><th>Vaccine</th><th>Dose</th>
                            <th>Given Date</th><th>Next Due</th><th>Status</th><th class="text-center">Action</th>
                        </tr></thead>
                        <tbody>
                        @forelse($records as $record)
                        <tr>
                            <td class="ps-3 fw-semibold">
                                {{ $record->person?->name ?? '—' }}
                                <div class="small"><span class="badge bg-{{ $record->person_type === 'student' ? 'info' : 'warning' }} text-dark">{{ ucfirst($record->person_type) }}</span></div>
                            </td>
                            <td class="fw-semibold">{{ $record->vaccine_name }}</td>
                            <td class="small">
                                Dose {{ $record->dose_number }}
                                @if($record->dose_label) <br><span class="text-muted">{{ $record->dose_label }}</span> @endif
                            </td>
                            <td class="small">{{ bs_date($record->administered_date, 'd M Y') ?? '—' }}</td>
                            <td class="small">
                                @if($record->next_due_date)
                                    <span class="{{ $record->next_due_date->isPast() ? 'text-danger fw-bold' : ($record->next_due_date->lte(now()->addDays(30)) ? 'text-warning' : '') }}">
                                        {{ bs_date($record->next_due_date, 'd M Y') }}
                                    </span>
                                @else —
                                @endif
                            </td>
                            <td>
                                @php $vStatusClass = ['given' => 'vacc-given', 'pending' => 'vacc-pending', 'overdue' => 'vacc-overdue', 'skipped' => 'vacc-skipped']; @endphp
                                <span class="{{ $vStatusClass[$record->status] ?? '' }}">{{ ucfirst($record->status) }}</span>
                            </td>
                            <td class="text-center">
                                @if($record->status === 'pending')
                                <button class="btn btn-xs btn-outline-success py-0 px-1" data-bs-toggle="modal" data-bs-target="#markGiven{{ $record->id }}" title="Mark Given">
                                    <i class="bi bi-check2-circle"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.health.vaccinations.skip', $record) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-xs btn-outline-secondary py-0 px-1" title="Skip">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>

                        {{-- Mark Given Modal --}}
                        <div class="modal fade" id="markGiven{{ $record->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content bg-dark text-light border-secondary">
                                    <div class="modal-header border-secondary">
                                        <h6 class="modal-title">Mark Vaccine Given — {{ $record->vaccine_name }}</h6>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="{{ route('admin.health.vaccinations.given', $record) }}">
                                        @csrf @method('PATCH')
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-6">
                                                    <label class="form-label small">Administered Date *</label>
                                                    <input type="date" name="administered_date" class="form-control" value="{{ today()->format('Y-m-d') }}" required>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small">Administered By</label>
                                                    <input type="text" name="administered_by" class="form-control">
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small">Batch No.</label>
                                                    <input type="text" name="batch_no" class="form-control" value="{{ $record->batch_no }}">
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small">Next Due Date</label>
                                                    <input type="date" name="next_due_date" class="form-control" value="{{ $record->next_due_date?->format('Y-m-d') }}">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label small">Notes</label>
                                                    <textarea name="notes" class="form-control" rows="2">{{ $record->notes }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-secondary">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button class="btn btn-success fw-semibold"><i class="bi bi-check2 me-1"></i>Confirm Given</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No vaccination records found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{ $records->links() }}
    </div>
</div>

</div></div>
@endsection

@section('script')
<script>
const vaccStudents = @json($students->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values());
const vaccStaff = @json($staff->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values());

function updateVaccPersonList() {
    const type = document.getElementById('vaccPersonType').value;
    const list = type === 'staff' ? vaccStaff : vaccStudents;
    const sel  = document.getElementById('vaccPersonSelect');
    sel.innerHTML = '<option value="">— Select —</option>';
    list.forEach(p => {
        const o = document.createElement('option');
        o.value = p.id; o.textContent = p.name;
        sel.appendChild(o);
    });
}

document.getElementById('vaccPersonType').addEventListener('change', updateVaccPersonList);
updateVaccPersonList();
</script>
@endsection
