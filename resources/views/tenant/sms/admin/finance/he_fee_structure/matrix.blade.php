@extends('tenant.sms.layouts.app')

@section('style')
<style>
.hefs-bar { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:.8rem 1.2rem; margin-bottom:1rem; display:flex; align-items:flex-end; gap:1rem; flex-wrap:wrap; }
.hefs-bar label { display:block; font-size:.7rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.05em; margin-bottom:3px; }
.hefs-bar select { border:1px solid #e2e8f0; border-radius:8px; padding:.4rem .7rem; font-size:.88rem; background:#f8fafc; min-width:170px; }
.hefs-title { font-size:1.05rem; font-weight:800; color:#0f172a; margin:0 0 .6rem; padding:.5rem 0; border-bottom:2px solid #e2e8f0; }
.hefs-row td { padding:.55rem 1rem; vertical-align:middle; }
.hefs-row:hover td { background:#f0f7ff; }
.hefs-row.disabled .name { color:#94a3b8; }
.hefs-amt { width:140px; border:1.5px solid #e2e8f0; border-radius:8px; padding:.35rem .6rem; font-size:.88rem; text-align:right; }
.hefs-amt:focus { outline:none; border-color:#7c3aed; background:#f5f3ff; }
.hefs-amt:disabled { background:#f8fafc; color:#94a3b8; }
.hefs-amt.set { border-color:#7c3aed; background:#f5f3ff; font-weight:600; }
.pill-rec { background:#ede9fe; color:#7c3aed; padding:.1rem .5rem; border-radius:5px; font-size:.7rem; font-weight:600; }
.pill-once { background:#f1f5f9; color:#475569; padding:.1rem .5rem; border-radius:5px; font-size:.7rem; font-weight:600; }
.hefs-save { position:sticky; bottom:0; background:#fff; border-top:2px solid #e2e8f0; padding:.75rem 1.25rem; display:flex; align-items:center; justify-content:space-between; gap:1rem; }
</style>
@endsection

@section('content')
@php $sessionId = $sessionId ?? $currentAcademicSessionId; @endphp
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid"><div class="row align-items-center py-1">
        <div class="col">
            <h4 class="mb-0 fw-semibold"><i class="bi bi-mortarboard-fill me-2" style="color:#7c3aed"></i>Higher-Ed Fee Structure</h4>
            <small class="text-muted">Set fees per Program &amp; Semester/Year level</small>
        </div>
        <div class="col-auto d-flex gap-2">
            <a href="{{ route('admin.finance.he-fee-structure.invoice-hub') }}" class="btn btn-sm" style="background:#7c3aed;color:#fff"><i class="bi bi-people-fill me-1"></i>HE Invoice Hub</a>
            <a href="{{ route('admin.finance.fee-structure.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-grid-3x3 me-1"></i>School Matrix</a>
        </div>
    </div></div></div>

    <div class="app-content"><div class="container-fluid">
        @include('tenant.sms.admin.finance._alerts')

        {{-- Selector --}}
        <form method="GET" class="hefs-bar">
            <div>
                <label>Academic Year</label>
                <select name="session_id" onchange="this.form.submit()">
                    @foreach($sessions as $s)<option value="{{ $s->id }}" @selected($s->id==$sessionId)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label>Program</label>
                <select name="program_id" onchange="this.form.submit()">
                    <option value="">— Select Program —</option>
                    @foreach($programs as $p)<option value="{{ $p->id }}" @selected($p->id==$selectedProgramId)>{{ $p->name }} ({{ $p->code }})</option>@endforeach
                </select>
            </div>
            @if($selectedProgramId)
            <div>
                <label>Level (Semester/Year)</label>
                <select name="level_id" onchange="this.form.submit()">
                    <option value="0">Program-wide (all levels)</option>
                    @foreach($levels as $l)<option value="{{ $l->id }}" @selected($l->id==$selectedLevelId)>{{ $l->label ?? ('Level '.$l->level_number) }}</option>@endforeach
                </select>
            </div>
            @endif
        </form>

        @if(!$selectedProgramId)
        <div class="card border-0 shadow-sm rounded-3"><div class="card-body text-center py-5 text-muted">
            <i class="bi bi-mortarboard fs-2 d-block mb-2 opacity-50"></i>
            Select a Program to set up its fee structure.
        </div></div>
        @else
        <form action="{{ route('admin.finance.he-fee-structure.save') }}" method="POST">
            @csrf
            <input type="hidden" name="session_id" value="{{ $sessionId }}">
            <input type="hidden" name="program_id" value="{{ $selectedProgramId }}">
            <input type="hidden" name="level_id" value="{{ $selectedLevelId }}">

            <div class="card border-0 shadow-sm rounded-3"><div class="card-body p-0">
                <div class="px-4 pt-3">
                    <p class="hefs-title">
                        {{ $selectedProgramName }}
                        @if($selectedLevelId) — {{ $selectedLevelLabel }} @else — <span class="text-muted">Program-wide</span> @endif
                    </p>
                </div>

                <table class="table table-borderless mb-0">
                    <thead><tr style="background:#f8fafc">
                        <th width="42" class="ps-4"></th>
                        <th>Fee Name</th>
                        <th width="130">Type</th>
                        <th width="160" class="text-end">Amount <span class="text-danger">*</span></th>
                        <th width="140" class="text-center">All Levels</th>
                    </tr></thead>
                    <tbody>
                        @foreach($feeTypes as $ft)
                        @php
                            $cur = $matrixData[$ft->id] ?? null;
                            $on  = isset($enabledFees[$ft->id]);
                            $rec = in_array($ft->frequency, ['monthly','quarterly','yearly','semester']);
                        @endphp
                        <tr class="hefs-row {{ $on ? '' : 'disabled' }}" id="r{{ $ft->id }}">
                            <td class="ps-4 text-center">
                                <input type="checkbox" name="enabled[{{ $ft->id }}]" value="1" class="form-check-input cb" data-id="{{ $ft->id }}" {{ $on?'checked':'' }}>
                            </td>
                            <td class="name fw-semibold">{{ $ft->name }}</td>
                            <td><span class="{{ $rec?'pill-rec':'pill-once' }}">{{ $rec?'Recurring':'One-time' }}</span></td>
                            <td class="text-end pe-4">
                                <input type="number" name="amounts[{{ $ft->id }}]" id="a{{ $ft->id }}"
                                    class="hefs-amt {{ $cur!==null?'set':'' }}"
                                    value="{{ $cur!==null?$cur:($on?$ft->amount:'') }}"
                                    placeholder="{{ number_format($ft->amount,2) }}" step="0.01" min="0" {{ $on?'':'disabled' }}>
                            </td>
                            <td class="text-center">
                                <input type="checkbox" name="apply_all_levels[{{ $ft->id }}]" value="1" class="form-check-input" title="Apply this amount to every level of this program">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="hefs-save">
                    <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Tick a fee to include it. "All Levels" copies the amount to every semester/year of this program.</small>
                    <button type="submit" class="btn px-4" style="background:#7c3aed;color:#fff"><i class="bi bi-save me-1"></i>Save Fee Structure</button>
                </div>
            </div></div>
        </form>
        @endif
    </div></div>
</main>

<script>
document.querySelectorAll('.cb').forEach(cb => cb.addEventListener('change', function() {
    const a = document.getElementById('a' + this.dataset.id);
    const r = document.getElementById('r' + this.dataset.id);
    a.disabled = !this.checked;
    r.classList.toggle('disabled', !this.checked);
    if (!this.checked) a.value = '';
}));
document.querySelectorAll('.hefs-amt').forEach(i => i.addEventListener('input', function(){ this.classList.toggle('set', this.value!==''); }));
</script>
@endsection
