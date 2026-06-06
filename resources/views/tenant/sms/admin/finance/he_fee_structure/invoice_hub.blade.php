@extends('tenant.sms.layouts.app')

@section('style')
<style>
.he-bar { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:.8rem 1.2rem; margin-bottom:1rem; display:flex; align-items:flex-end; gap:1rem; flex-wrap:wrap; }
.he-bar label { display:block; font-size:.7rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.05em; margin-bottom:3px; }
.he-bar select { border:1px solid #e2e8f0; border-radius:8px; padding:.4rem .7rem; font-size:.88rem; background:#f8fafc; min-width:170px; }
.he-scard { border:1.5px solid #e2e8f0; border-radius:10px; padding:.6rem .85rem; display:flex; align-items:center; gap:.7rem; cursor:pointer; transition:.12s; background:#fff; }
.he-scard:hover { border-color:#7c3aed; background:#f5f3ff; }
.he-scard.sel { border-color:#7c3aed; background:#ede9fe; }
.he-av { width:34px; height:34px; border-radius:8px; background:linear-gradient(135deg,#7c3aed,#1d4ed8); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.8rem; flex-shrink:0; }
</style>
@endsection

@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col">
            <h4 class="mb-0 fw-semibold"><i class="bi bi-people-fill me-2" style="color:#7c3aed"></i>Higher-Ed Invoice Hub</h4>
            <small class="text-muted">Generate semester/year invoices for program-enrolled students</small>
        </div>
        <div class="col-auto"><a href="{{ route('admin.finance.he-fee-structure.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-mortarboard me-1"></i>HE Fee Structure</a></div>
    </div></div></div>

    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')

        <form method="GET" class="he-bar">
            <div><label>Academic Year</label>
                <select name="session_id" onchange="this.form.submit()">
                    @foreach($sessions as $s)<option value="{{ $s->id }}" @selected($s->id==$sessionId)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div><label>Program</label>
                <select name="program_id" onchange="this.form.submit()">
                    <option value="">— Select Program —</option>
                    @foreach($programs as $p)<option value="{{ $p->id }}" @selected($p->id==$selectedProgramId)>{{ $p->name }}</option>@endforeach
                </select>
            </div>
            @if($selectedProgramId)
            <div><label>Level (Semester/Year)</label>
                <select name="level_id" onchange="this.form.submit()">
                    <option value="0">Program-wide fees</option>
                    @foreach($levels as $l)<option value="{{ $l->id }}" @selected($l->id==$selectedLevelId)>{{ $l->label ?? ('Level '.$l->level_number) }}</option>@endforeach
                </select>
            </div>
            @endif
        </form>

        @if(!$selectedProgramId)
        <div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-5 text-muted">
            <i class="bi bi-mortarboard fs-2 d-block mb-2 opacity-50"></i>Select a Program to load enrolled students.
        </div></div>
        @elseif($students->isEmpty())
        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>No active enrollments in this program yet. Enrol students via the Higher Education module first.</div>
        @else
        <form action="{{ route('admin.finance.he-fee-structure.bulk-generate') }}" method="POST" id="genForm">
            @csrf
            <input type="hidden" name="session_id" value="{{ $sessionId }}">
            <input type="hidden" name="program_id" value="{{ $selectedProgramId }}">
            <input type="hidden" name="program_level_id" value="{{ $selectedLevelId }}">

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header border-0 py-2 px-3 d-flex justify-content-between align-items-center" style="background:#f5f3ff;border-bottom:1px solid #e2e8f0!important">
                            <span class="small fw-semibold" style="color:#7c3aed"><span id="cnt">0</span> of {{ $students->count() }} selected</span>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-light border" onclick="selAll(true)">Select All</button>
                                <button type="button" class="btn btn-sm btn-light border" onclick="selAll(false)">Clear</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row g-2">
                                @foreach($students as $en)
                                @php $stu = $en->student; if(!$stu) continue; @endphp
                                <div class="col-md-6">
                                    <label class="he-scard">
                                        <input type="checkbox" name="student_ids[]" value="{{ $stu->id }}" class="form-check-input scb" onchange="sync(this)">
                                        <div class="he-av">{{ strtoupper(substr($stu->name,0,1)) }}</div>
                                        <div class="flex-grow-1">
                                            <div class="fw-semibold small">{{ $stu->name }}</div>
                                            <small class="text-muted">{{ $stu->admission_number }} · {{ $en->batch?->name }}</small>
                                        </div>
                                    </label>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-3">
                        <div class="card-header border-0" style="background:#f5f3ff"><h6 class="mb-0 fw-semibold" style="color:#7c3aed">Fee Preview</h6></div>
                        <div class="card-body">
                            @php $tot = 0; @endphp
                            @forelse($matrixData as $m)
                            @php $tot += (float)$m['amount']; @endphp
                            <div class="d-flex justify-content-between small mb-1"><span>{{ $m['name'] }}</span><span class="fw-semibold">Rs. {{ number_format($m['amount'],2) }}</span></div>
                            @empty
                            <p class="text-muted small mb-0">No fee structure for this program/level. <a href="{{ route('admin.finance.he-fee-structure.index', ['program_id'=>$selectedProgramId,'level_id'=>$selectedLevelId]) }}">Set it up →</a></p>
                            @endforelse
                            @if($tot > 0)
                            <hr class="my-2">
                            <div class="d-flex justify-content-between fw-bold"><span>Total / student</span><span style="color:#7c3aed">Rs. {{ number_format($tot,2) }}</span></div>
                            @endif

                            <div class="mt-3">
                                <label class="form-label small fw-semibold">Due Date</label>
                                <input type="date" name="due_date" class="form-control form-control-sm">
                            </div>

                            <button type="submit" class="btn w-100 mt-3 fw-bold" style="background:#7c3aed;color:#fff" {{ $tot>0?'':'disabled' }}>
                                <i class="bi bi-lightning-fill me-1"></i>Generate Invoices
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        @endif
    </div></div>
</main>

<script>
const sel = new Set();
function sync(cb){ cb.checked?sel.add(cb.value):sel.delete(cb.value); cb.closest('.he-scard').classList.toggle('sel',cb.checked); document.getElementById('cnt').textContent=sel.size; }
function selAll(v){ document.querySelectorAll('.scb').forEach(cb=>{cb.checked=v; sync(cb);}); }
</script>
@endsection
