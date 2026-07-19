@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .cas-grid { min-width: 900px; border-collapse: separate; border-spacing: 0; }
    .cas-grid thead th { position: sticky; top: 0; z-index: 5; background: #f8fafc; vertical-align: top; font-size: .72rem; }
    .cas-grid th.stick, .cas-grid td.stick { position: sticky; left: 0; z-index: 4; background: #fff; box-shadow: 1px 0 0 rgba(0,0,0,.06); min-width: 170px; }
    .cas-grid thead th.stick { z-index: 6; background: #f8fafc; }
    .cas-lo-head { max-width: 190px; }
    .cas-lo-head .area { display:inline-block; font-size:.6rem; font-weight:800; color:#0d6efd; background:rgba(13,110,253,.1); border-radius:999px; padding:.06rem .45rem; margin-bottom:.2rem; }
    .cas-lo-head .txt { font-weight:600; font-size:.66rem; line-height:1.35; color:#334155; display:block; }

    .cas-rate { display:flex; gap:.22rem; }
    .cas-rate label { flex:1; }
    .cas-rate input { display:none; }
    .cas-rate span {
        display:block; text-align:center; font-weight:800; font-size:.78rem; padding:.28rem 0;
        border:1.5px solid #e2e8f0; border-radius:8px; cursor:pointer; user-select:none; color:#94a3b8;
        transition: all .12s ease;
    }
    .cas-rate input:checked + span { color:#fff; border-color:transparent; }
    .cas-rate .r1 input:checked + span { background:#dc2626; }
    .cas-rate .r2 input:checked + span { background:#d97706; }
    .cas-rate .r3 input:checked + span { background:#2563eb; }
    .cas-rate .r4 input:checked + span { background:#16a34a; }

    .cas-support { margin-top:.3rem; display:none; }
    .cas-support.show { display:block; }
    .cas-support .lbl { font-size:.56rem; font-weight:800; letter-spacing:.03em; text-transform:uppercase; color:#d97706; margin-bottom:.12rem; display:block; }
    .cas-support .cas-rate span { padding:.14rem 0; font-size:.68rem; border-radius:6px; }

    .cas-cell { min-width: 130px; vertical-align: top; }
    .cas-legend span { font-size:.68rem; font-weight:700; border-radius:999px; padding:.18rem .6rem; }
    .cas-avg { font-weight:800; font-variant-numeric:tabular-nums; }

    html.dark .cas-grid thead th, html.dark .cas-grid thead th.stick { background:#16263b; color:rgba(255,255,255,.78); }
    html.dark .cas-grid td.stick { background:#0f1c2e; box-shadow:1px 0 0 rgba(255,255,255,.06); }
    html.dark .cas-lo-head .txt { color: rgba(255,255,255,.72); }
    html.dark .cas-rate span { border-color: rgba(255,255,255,.14); }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid">
        <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-ui-checks-grid text-danger me-2"></i>CAS Assessment Entry</h4>
        <p class="text-muted small mb-3 mt-1">Rate each learning outcome on your school's CAS scale (configure in <a href="{{ route('admin.cas.settings') }}">CAS Settings</a>). Students at or below level {{ $supportThreshold }} get a re-assessment row (थप सहायतापछिको मूल्याङ्कन) after remedial support.</p>
    </div></div>
    <div class="app-content"><div class="container-fluid"><x-alert />

        {{-- Filters --}}
        <div class="card border-0 shadow-sm mb-4"><div class="card-body">
            <form method="GET" class="row g-2 align-items-end" id="casFilter">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Class</label>
                    <select name="class_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Select class…</option>
                        @foreach($getClass as $c)
                            <option value="{{ $c->id }}" @selected($classId == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Section</label>
                    <select name="section_id" class="form-select" onchange="this.form.submit()">
                        <option value="">All</option>
                        @foreach(($getClass->firstWhere('id', $classId)?->activeSections ?? []) as $sec)
                            <option value="{{ $sec->id }}" @selected($sectionId == $sec->id)>{{ $sec->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Subject</label>
                    <select name="subject_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Select subject…</option>
                        @foreach($subjects as $s)
                            <option value="{{ $s->id }}" @selected($subjectId == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Unit (विषयक्षेत्र/एकाइ)</label>
                    <select name="unit_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Select unit…</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}" @selected(($unit->id ?? null) == $u->id)>{{ $u->title }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div></div>

        @if($unit && $students->isNotEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div>
                        <strong>{{ $unit->title }}</strong>
                        <span class="text-muted small ms-2">{{ $students->count() }} students × {{ $unit->activeOutcomes->count() }} indicators — {{ $session->name ?? '' }}</span>
                    </div>
                    <div class="cas-legend d-flex gap-1 flex-wrap">
                        @foreach($levels as $n => $level)
                            <span class="bg-light border text-secondary">{{ $n }} = {{ $level['en'] }} ({{ $level['np'] }})</span>
                        @endforeach
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 68vh">
                    <table class="table table-hover mb-0 align-middle cas-grid">
                        <thead><tr>
                            <th class="stick ps-3">Student</th>
                            @foreach($unit->activeOutcomes as $lo)
                                <th class="cas-lo-head">
                                    @if($lo->content_area)<span class="area">{{ $lo->content_area }}</span>@endif
                                    <span class="txt" title="{{ $lo->description }}">{{ \Illuminate\Support\Str::limit($lo->description, 70) }}</span>
                                </th>
                            @endforeach
                            <th class="text-center" style="min-width:90px">Unit %</th>
                        </tr></thead>
                        <tbody>
                        @foreach($students as $student)
                            <tr data-student="{{ $student->id }}">
                                <td class="stick ps-3">
                                    <div class="fw-semibold">{{ trim($student->name . ' ' . ($student->last_name ?? '')) }}</div>
                                    <div class="text-muted small">Roll {{ $student->roll_number ?? '—' }}</div>
                                </td>
                                @foreach($unit->activeOutcomes as $lo)
                                    @php
                                        $cell = $matrix[$student->id . '_' . $lo->id] ?? null;
                                        $regular = $cell?->regular_rating;
                                        $support = $cell?->support_rating;
                                    @endphp
                                    <td class="cas-cell" data-outcome="{{ $lo->id }}">
                                        <div class="cas-rate" data-kind="regular">
                                            @foreach($levels as $n => $level)
                                                <label class="r{{ min($n, 4) }}" title="{{ $level['en'] }}{{ $level['np'] ? ' ('.$level['np'].')' : '' }}">
                                                    <input type="radio" name="ratings[{{ $student->id }}][{{ $lo->id }}][regular]" value="{{ $n }}" @checked($regular === $n)>
                                                    <span>{{ $n }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        <div class="cas-support {{ ($regular !== null && $regular <= $supportThreshold) || $support ? 'show' : '' }}">
                                            <span class="lbl">Re-assess (थप सहायतापछि)</span>
                                            <div class="cas-rate" data-kind="support">
                                                @foreach($levels as $n => $level)
                                                    <label class="r{{ min($n, 4) }}" title="{{ $level['en'] }}">
                                                        <input type="radio" name="ratings[{{ $student->id }}][{{ $lo->id }}][support]" value="{{ $n }}" @checked($support === $n)>
                                                        <span>{{ $n }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </td>
                                @endforeach
                                <td class="text-center cas-avg" data-role="unitpct">—</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="card-footer d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <label class="small fw-semibold text-secondary mb-0">Method:</label>
                        <select id="casMethod" class="form-select form-select-sm" style="max-width:280px">
                            <option value="">— not specified —</option>
                            @foreach($methods as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button id="casSave" class="btn btn-danger px-4"><i class="bi bi-floppy-fill me-1"></i>Save Ratings</button>
                </div>
            </div>
        @elseif($unit)
            <div class="alert alert-warning"><i class="bi bi-people me-1"></i>No students found for this class/section.</div>
        @elseif($classId && $subjectId)
            <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Pick a unit to start rating. No units? Build them in <a href="{{ route('admin.cas.curriculum') }}?class_id={{ $classId }}&subject_id={{ $subjectId }}">CAS Curriculum</a>.</div>
        @endif
    </div></div>
</main>
@endsection

@section('script')
@if($unit && $students->isNotEmpty())
<script>
(function () {
    const csrf = '{{ csrf_token() }}';
    const MAXL = {{ max(array_keys($levels)) }};
    const SUPPORT_AT = {{ $supportThreshold }};

    // Live unit % per row: sum(effective) / (4 × rated) × 100 — the CDC formula.
    function recalcRow(tr) {
        let sum = 0, rated = 0;
        tr.querySelectorAll('td.cas-cell').forEach(td => {
            const reg = td.querySelector('[data-kind="regular"] input:checked');
            const sup = td.querySelector('[data-kind="support"] input:checked');
            const eff = sup ? +sup.value : (reg ? +reg.value : null);
            if (eff !== null) { sum += eff; rated++; }
        });
        const cell = tr.querySelector('[data-role="unitpct"]');
        cell.textContent = rated ? Math.round(sum / (MAXL * rated) * 100) + '%' : '—';
    }

    document.querySelectorAll('tr[data-student]').forEach(recalcRow);

    document.querySelectorAll('.cas-grid').forEach(grid => {
        grid.addEventListener('change', e => {
            if (e.target.matches('.cas-rate input')) {
                const td = e.target.closest('td');
                if (e.target.closest('[data-kind="regular"]')) {
                    // Show re-assessment when the regular rating is 1-2.
                    td.querySelector('.cas-support').classList.toggle('show', +e.target.value <= SUPPORT_AT || !!td.querySelector('[data-kind="support"] input:checked'));
                }
                recalcRow(e.target.closest('tr'));
            }
        });
    });

    document.getElementById('casSave').addEventListener('click', async function () {
        const btn = this;
        const ratings = {};
        document.querySelectorAll('tr[data-student]').forEach(tr => {
            const sid = tr.dataset.student;
            tr.querySelectorAll('td.cas-cell').forEach(td => {
                const oid = td.dataset.outcome;
                const reg = td.querySelector('[data-kind="regular"] input:checked');
                const sup = td.querySelector('[data-kind="support"] input:checked');
                if (reg || sup) {
                    (ratings[sid] ??= {})[oid] = {
                        regular: reg ? reg.value : '',
                        support: sup ? sup.value : '',
                    };
                }
            });
        });

        if (!Object.keys(ratings).length) { alert('Nothing to save yet — rate at least one indicator.'); return; }

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving…';
        try {
            const res = await fetch('{{ route('admin.cas.assess.save') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    unit_id: {{ $unit->id }},
                    method: document.getElementById('casMethod').value,
                    ratings,
                }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Save failed');
            btn.classList.replace('btn-danger', 'btn-success');
            btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>' + (data.message || 'Saved');
            setTimeout(() => { btn.classList.replace('btn-success', 'btn-danger'); btn.innerHTML = '<i class="bi bi-floppy-fill me-1"></i>Save Ratings'; btn.disabled = false; }, 2200);
        } catch (err) {
            alert(err.message);
            btn.innerHTML = '<i class="bi bi-floppy-fill me-1"></i>Save Ratings';
            btn.disabled = false;
        }
    });
})();
</script>
@endif
@endsection
