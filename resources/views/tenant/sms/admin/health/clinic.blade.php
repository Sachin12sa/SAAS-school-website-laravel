@extends('tenant.sms.layouts.app')
@section('style') @include('tenant.sms.admin.health._styles') @endsection
@section('content')
<div class="app-content-header"><div class="container-fluid">
    <h4 class="fw-semibold mb-1"><i class="bi bi-clipboard2-pulse text-danger me-2"></i>Clinic / Sick Bay</h4>
    <p class="text-muted small mb-0">Log visits, record vitals, track treatments, and discharge patients.</p>
</div></div>
<div class="app-content"><div class="container-fluid"><x-alert />

<div class="row g-4">
    {{-- New Visit Form --}}
    <div class="col-lg-4">
        <div class="health-panel">
            <div class="panel-head"><h6 class="panel-title"><i class="bi bi-plus-circle me-1"></i>New Visit</h6></div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.health.clinic.store') }}">@csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Person Type *</label>
                        <select name="person_type" class="form-select" id="personType" required>
                            <option value="student">Student</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Person *</label>
                        <select name="person_id" class="form-select" id="personSelect" required>
                            <option value="">— Select —</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Date</label>
                            <input type="date" name="visit_date" class="form-control" value="{{ today()->format('Y-m-d') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Time</label>
                            <input type="time" name="visit_time" class="form-control" value="{{ now()->format('H:i') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Complaint</label>
                        <textarea name="complaint" class="form-control" rows="2" placeholder="Chief complaint..."></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small">Temp (°C)</label>
                            <input type="number" name="temperature" class="form-control" step="0.1" min="30" max="45" placeholder="37.0">
                        </div>
                        <div class="col-4">
                            <label class="form-label small">Pulse (bpm)</label>
                            <input type="number" name="pulse" class="form-control" placeholder="72">
                        </div>
                        <div class="col-4">
                            <label class="form-label small">BP</label>
                            <input type="text" name="blood_pressure" class="form-control" placeholder="120/80">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Treatment Given</label>
                        <textarea name="treatment_given" class="form-control" rows="2" placeholder="Medication, first aid..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Medicines Given</label>
                        <textarea name="medicines_given" class="form-control" rows="1" placeholder="e.g. Paracetamol 500mg x 2"></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="rest_given" value="1" id="restGiven">
                                <label class="form-check-label small" for="restGiven">Rest Given</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="referred" value="1" id="referred" onchange="toggleReferred(this)">
                                <label class="form-check-label small" for="referred">Referred</label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3 d-none" id="referredToDiv">
                        <label class="form-label small">Referred To</label>
                        <input type="text" name="referred_to" class="form-control" placeholder="Hospital / Doctor name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="treated">Treated</option>
                            <option value="under_observation">Under Observation</option>
                            <option value="referred">Referred</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Follow-up Date</label>
                        <input type="date" name="follow_up_date" class="form-control">
                    </div>

                    <button class="btn btn-danger w-100 fw-semibold"><i class="bi bi-plus-circle me-1"></i>Record Visit</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Visit List --}}
    <div class="col-lg-8">
        {{-- Filters --}}
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <input type="date" name="date" class="form-control form-control-sm" value="{{ request('date', today()->format('Y-m-d')) }}">
            </div>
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
                    <option value="treated" {{ request('status') == 'treated' ? 'selected' : '' }}>Treated</option>
                    <option value="under_observation" {{ request('status') == 'under_observation' ? 'selected' : '' }}>Under Observation</option>
                    <option value="discharged" {{ request('status') == 'discharged' ? 'selected' : '' }}>Discharged</option>
                    <option value="referred" {{ request('status') == 'referred' ? 'selected' : '' }}>Referred</option>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-outline-danger">Filter</button>
                <a href="{{ route('admin.health.clinic') }}" class="btn btn-sm btn-outline-secondary ms-1">Clear</a>
            </div>
        </form>

        <div class="health-panel">
            <div class="panel-head">
                <h6 class="panel-title"><i class="bi bi-list-ul me-1"></i>Visits</h6>
                <span class="badge bg-danger">{{ $visits->total() }}</span>
            </div>
            <div class="panel-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mini-table mb-0">
                        <thead><tr>
                            <th class="ps-3">Person</th><th>Type</th><th>Complaint</th>
                            <th>Vitals</th><th>Treatment</th><th>Status</th><th class="text-center">Action</th>
                        </tr></thead>
                        <tbody>
                        @forelse($visits as $visit)
                        <tr>
                            <td class="ps-3 fw-semibold">
                                {{ $visit->person?->name ?? '—' }}
                                <div class="small text-muted">{{ bs_date($visit->visit_date, 'd M Y') }} {{ $visit->visit_time ?? '' }}</div>
                            </td>
                            <td><span class="badge bg-{{ $visit->person_type === 'student' ? 'info' : 'warning' }} text-dark small">{{ ucfirst($visit->person_type) }}</span></td>
                            <td class="small text-muted">{{ \Str::limit($visit->complaint, 30) ?? '—' }}</td>
                            <td class="small">
                                @if($visit->temperature) <span title="Temperature">{{ $visit->temperature }}°C</span> @endif
                                @if($visit->pulse) | <span title="Pulse">{{ $visit->pulse }} bpm</span> @endif
                                @if($visit->blood_pressure) | <span title="BP">{{ $visit->blood_pressure }}</span> @endif
                            </td>
                            <td class="small text-muted">{{ \Str::limit($visit->treatment_given, 30) ?? '—' }}</td>
                            <td>
                                @php $statusColors = ['treated' => 'success', 'under_observation' => 'warning', 'discharged' => 'secondary', 'referred' => 'danger']; @endphp
                                <span class="badge bg-{{ $statusColors[$visit->status] ?? 'secondary' }}">{{ ucwords(str_replace('_', ' ', $visit->status)) }}</span>
                                @if($visit->referred) <span class="badge bg-danger ms-1">Referred</span> @endif
                            </td>
                            <td class="text-center">
                                <button class="btn btn-xs btn-outline-info py-0 px-1" data-bs-toggle="modal" data-bs-target="#editVisit{{ $visit->id }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                @if($visit->status === 'under_observation')
                                <form method="POST" action="{{ route('admin.health.clinic.discharge', $visit) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-xs btn-outline-success py-0 px-1" title="Discharge"><i class="bi bi-box-arrow-right"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>

                        {{-- Edit Visit Modal --}}
                        <div class="modal fade" id="editVisit{{ $visit->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content bg-dark text-light border-secondary">
                                    <div class="modal-header border-secondary">
                                        <h6 class="modal-title">Edit Visit — {{ $visit->person?->name }}</h6>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="{{ route('admin.health.clinic.update', $visit) }}">
                                        @csrf @method('PUT')
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-12">
                                                    <label class="form-label small">Complaint</label>
                                                    <textarea name="complaint" class="form-control" rows="2">{{ $visit->complaint }}</textarea>
                                                </div>
                                                <div class="col-3">
                                                    <label class="form-label small">Temperature</label>
                                                    <input type="number" name="temperature" class="form-control" value="{{ $visit->temperature }}" step="0.1">
                                                </div>
                                                <div class="col-3">
                                                    <label class="form-label small">Pulse</label>
                                                    <input type="number" name="pulse" class="form-control" value="{{ $visit->pulse }}">
                                                </div>
                                                <div class="col-3">
                                                    <label class="form-label small">Blood Pressure</label>
                                                    <input type="text" name="blood_pressure" class="form-control" value="{{ $visit->blood_pressure }}">
                                                </div>
                                                <div class="col-3">
                                                    <label class="form-label small">Status</label>
                                                    <select name="status" class="form-select">
                                                        @foreach(['treated', 'under_observation', 'discharged', 'referred'] as $s)
                                                            <option value="{{ $s }}" {{ $visit->status == $s ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small">Treatment Given</label>
                                                    <textarea name="treatment_given" class="form-control" rows="2">{{ $visit->treatment_given }}</textarea>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small">Medicines Given</label>
                                                    <textarea name="medicines_given" class="form-control" rows="2">{{ $visit->medicines_given }}</textarea>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small">Follow-up Date</label>
                                                    <input type="date" name="follow_up_date" class="form-control" value="{{ $visit->follow_up_date?->format('Y-m-d') }}">
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small">Follow-up Notes</label>
                                                    <textarea name="follow_up_notes" class="form-control" rows="1">{{ $visit->follow_up_notes }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-secondary">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button class="btn btn-info text-dark fw-semibold">Save</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No visits found for this date.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{ $visits->links() }}
    </div>
</div>

</div></div>
@endsection

@section('script')
<script>
const students = @json($students->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values());
const staff = @json($staff->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values());

function updatePersonList() {
    const type = document.getElementById('personType').value;
    const list = type === 'staff' ? staff : students;
    const sel  = document.getElementById('personSelect');
    sel.innerHTML = '<option value="">— Select —</option>';
    list.forEach(p => {
        const o = document.createElement('option');
        o.value = p.id; o.textContent = p.name;
        sel.appendChild(o);
    });
}

function toggleReferred(cb) {
    document.getElementById('referredToDiv').classList.toggle('d-none', !cb.checked);
}

document.getElementById('personType').addEventListener('change', updatePersonList);
updatePersonList();
</script>
@endsection
