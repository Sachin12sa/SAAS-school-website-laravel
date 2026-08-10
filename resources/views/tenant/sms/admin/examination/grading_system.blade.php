@extends('tenant.sms.layouts.app')

@section('style')
<style>
    /* ── System cards ─────────────────────────────────────────────────────── */
    .gs-card { border: 1px solid #e2e8f0; border-radius: 14px; transition: box-shadow .15s ease; }
    .gs-card:hover { box-shadow: 0 6px 18px rgba(15,23,42,.08); }
    .gs-card.is-default { border-color: #16a34a; }
    .gs-badge-default { background: rgba(22,163,74,.12); color: #16a34a; font-weight: 800; font-size: .64rem; letter-spacing: .04em; }
    .gs-meth { font-size: .68rem; font-weight: 700; background: rgba(13,110,253,.1); color: #0d6efd; border-radius: 999px; padding: .14rem .55rem; }
    .gs-mini-band { display: inline-flex; align-items: center; gap: .25rem; font-size: .66rem; font-weight: 700; background: #f1f5f9; border-radius: 6px; padding: .12rem .4rem; }
    .gs-mini-band small { color: #64748b; font-weight: 600; }

    /* ── Builder modal ────────────────────────────────────────────────────── */
    .gsb-meth-card { border: 2px solid #e2e8f0; border-radius: 12px; padding: .9rem; cursor: pointer; height: 100%; position: relative; transition: all .12s ease; }
    .gsb-meth-card:hover { border-color: #94a3b8; }
    .gsb-meth-card.active { border-color: #6d28d9; box-shadow: 0 0 0 3px rgba(109,40,217,.12); }
    .gsb-meth-card .tick { position: absolute; top: .6rem; right: .6rem; width: 20px; height: 20px; border-radius: 50%; background: #6d28d9; color: #fff; display: none; align-items: center; justify-content: center; font-size: .7rem; }
    .gsb-meth-card.active .tick { display: inline-flex; }
    .gsb-formula { background: #f8fafc; border: 1px solid #eef2f7; border-radius: 8px; padding: .45rem .6rem; font-size: .72rem; font-weight: 600; color: #334155; margin: .4rem 0; }
    .gsb-hint { font-size: .68rem; color: #64748b; }

    #gsbIntervals input { font-weight: 600; }
    #gsbIntervals .form-control-sm { font-variant-numeric: tabular-nums; }
    .gsb-cover { font-size: .72rem; font-weight: 700; }
    .gsb-cover.ok { color: #16a34a; }
    .gsb-cover.bad { color: #dc2626; }

    html.dark .gs-card { border-color: rgba(255,255,255,.1); }
    html.dark .gs-mini-band { background: rgba(255,255,255,.06); }
    html.dark .gsb-meth-card { border-color: rgba(255,255,255,.14); }
    html.dark .gsb-formula { background: rgba(255,255,255,.05); border-color: rgba(255,255,255,.08); color: rgba(255,255,255,.75); }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header"><div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h4 class="mb-0 fw-semibold text-dark"><i class="bi bi-award text-danger me-2"></i>Grading System</h4>
            <p class="text-muted small mb-0 mt-1">Define how percentages become grades, grade points, and GPA — per system, with its own calculation methodology.</p>
        </div>
        <button class="btn btn-primary" onclick="gsbOpen()"><i class="bi bi-plus-lg me-1"></i>Add New Grading System</button>
    </div></div>

    <div class="app-content"><div class="container-fluid"><x-alert />

        <div class="row g-3">
            @forelse($systems as $system)
                <div class="col-lg-6 col-xxl-4">
                    <div class="gs-card p-3 h-100 {{ $system->is_default ? 'is-default' : '' }} bg-body">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div>
                                <strong class="fs-6">{{ $system->name }}</strong>
                                <span class="badge text-bg-light ms-1">v{{ $system->version }}</span>
                                @if($system->is_default)<span class="badge gs-badge-default ms-1">ACTIVE DEFAULT</span>@endif
                                @if($system->status === \App\Models\GradeScale::STATUS_DRAFT)
                                    <span class="badge text-bg-warning ms-1">DRAFT</span>
                                @elseif($system->status === \App\Models\GradeScale::STATUS_ARCHIVED)
                                    <span class="badge text-bg-secondary ms-1">ARCHIVED</span>
                                @endif
                                @if($system->isLocked())
                                    <span class="badge text-bg-dark ms-1" title="Has graded published results — intervals can no longer change. Create a new version to revise.">🔒 LOCKED</span>
                                @endif
                                <div class="text-muted small">{{ $system->description ?: 'No description' }}</div>
                            </div>
                            <span class="gs-meth">{{ \App\Models\GradeScale::METHODOLOGIES[$system->methodology ?? 'credit_weighted']['label'] ?? $system->methodology }}</span>
                        </div>

                        <div class="d-flex flex-wrap gap-1 my-2">
                            @forelse($system->bands as $band)
                                <span class="gs-mini-band">{{ $band->name }} <small>{{ rtrim(rtrim(number_format($band->percent_from,1),'0'),'.') }}–{{ rtrim(rtrim(number_format($band->percent_to ?? 100,1),'0'),'.') }}% · {{ $band->grade_point }}</small></span>
                            @empty
                                <span class="text-muted small">No intervals — NEB fallback applies.</span>
                            @endforelse
                        </div>

                        @php
                            // Built here (plain variable) rather than inline in @json(...):
                            // Blade truncates a multi-line closure+array argument at compile time.
                            $systemPayload = [
                                'id'          => $system->id,
                                'name'        => $system->name,
                                'description' => $system->description,
                                'methodology' => $system->methodology ?? 'credit_weighted',
                                'is_default'  => $system->is_default,
                                'intervals'   => $system->bands->map(fn ($b) => [
                                    'from'    => (float) $b->percent_from,
                                    'to'      => (float) ($b->percent_to ?? 100),
                                    'grade'   => $b->name,
                                    'gp'      => (float) $b->grade_point,
                                    'remarks' => $b->remarks,
                                ])->values(),
                            ];
                        @endphp
                        <div class="d-flex gap-2 mt-2">
                            @if($system->isLocked())
                                {{-- A locked system's bands are academic history. The only
                                     edit path is a fresh version with the bands carried over. --}}
                                <form method="POST" action="{{ route('admin.examination.grading-system.new-version', $system->id) }}" class="flex-fill">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary w-100"><i class="bi bi-layers me-1"></i>New version</button>
                                </form>
                            @else
                                <button class="btn btn-sm btn-outline-primary flex-fill" onclick='gsbOpen(@json($systemPayload))'><i class="bi bi-pencil me-1"></i>Manage</button>
                            @endif
                            @if($system->status === \App\Models\GradeScale::STATUS_DRAFT)
                                <form method="POST" action="{{ route('admin.examination.grading-system.activate', $system->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-success" title="Activate this version (archives the previous one)"><i class="bi bi-check2-circle"></i> Activate</button>
                                </form>
                            @endif
                            @unless($system->is_default)
                                <a class="btn btn-sm btn-outline-success" href="{{ route('admin.examination.grading-system.default', $system->id) }}" title="Make this the tenant default"><i class="bi bi-check2-circle"></i></a>
                                @unless($system->isLocked())
                                    <a class="btn btn-sm btn-outline-danger" href="{{ route('admin.examination.grading-system.delete', $system->id) }}" onclick="return confirm('Delete grading system \'{{ addslashes($system->name) }}\'?')"><i class="bi bi-trash3"></i></a>
                                @endunless
                            @endunless
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">
                    <i class="bi bi-award fs-1 d-block mb-2 opacity-50"></i>
                    No grading system yet. Click <strong>Add New Grading System</strong> — the NEB standard loads with one click.
                </div></div></div>
            @endforelse
        </div>
    </div></div>
</main>

{{-- ── Builder modal ──────────────────────────────────────────────────────── --}}
<div class="modal fade" id="gsbModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('admin.examination.grading-system.store') }}" id="gsbForm">
            @csrf
            <input type="hidden" name="id" id="gsbId">
            <div class="modal-header">
                <h5 class="modal-title fw-semibold" id="gsbTitle">Add New Grading System</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0">Grading System Info</h6>
                    <button type="button" class="btn btn-success btn-sm" onclick="gsbUseNeb()"><i class="bi bi-stars me-1"></i>Use NEB Grading</button>
                </div>

                <label class="form-label small fw-semibold text-secondary">Grading System Name <span class="text-danger">*</span></label>
                <input class="form-control mb-3" name="name" id="gsbName" placeholder="e.g. NEB" required>

                <label class="form-label small fw-semibold text-secondary">Description</label>
                <textarea class="form-control mb-3" name="description" id="gsbDesc" rows="2" placeholder="Brief description of this grading system version"></textarea>

                <label class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" name="is_default" id="gsbDefault" value="1">
                    <span class="form-check-label fw-semibold small">Set as Active Default</span>
                </label>

                <h6 class="fw-bold">Calculation Methodology</h6>
                <p class="text-muted small mb-2">Select the method used to calculate GPA and final grades.</p>
                <input type="hidden" name="methodology" id="gsbMeth" value="credit_weighted">
                <div class="row g-3 mb-4">
                    @foreach($methodologies as $key => $m)
                        <div class="col-md-4">
                            <div class="gsb-meth-card" data-meth="{{ $key }}" onclick="gsbPickMeth('{{ $key }}')">
                                <span class="tick"><i class="bi bi-check-lg"></i></span>
                                <strong class="small">{{ $m['label'] }}</strong>
                                <div class="gsb-formula">{{ $m['formula'] }}</div>
                                <div class="gsb-hint">{{ $m['hint'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0">Grading Intervals</h6>
                    <div class="d-flex align-items-center gap-3">
                        <span class="gsb-cover" id="gsbCover"></span>
                        <button type="button" class="btn btn-success btn-sm" onclick="gsbAddRow()"><i class="bi bi-plus-lg me-1"></i>Add Interval</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr class="table-light text-uppercase text-secondary small">
                            <th style="width:12%">From (%)</th><th style="width:12%">To (%)</th>
                            <th>Interval label</th><th style="width:12%">Grade</th>
                            <th style="width:13%">Grade point</th><th>Remarks</th><th style="width:4%"></th>
                        </tr></thead>
                        <tbody id="gsbIntervals"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary px-4"><i class="bi bi-floppy-fill me-1"></i>Save Grading System</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('script')
<script>
    const NEB = @json($nebIntervals);
    let gsbModal;

    function rowHtml(i, v = {}) {
        return `<tr>
            <td><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm" name="intervals[${i}][from]" value="${v.from ?? ''}" required oninput="gsbCoverage()"></td>
            <td><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm" name="intervals[${i}][to]" value="${v.to ?? ''}" required oninput="gsbCoverage()"></td>
            <td><input class="form-control form-control-sm" value="${v.label ?? ''}" placeholder="auto (e.g. 90% to 100%)" readonly tabindex="-1" data-role="label"></td>
            <td><input class="form-control form-control-sm" name="intervals[${i}][grade]" value="${v.grade ?? ''}" placeholder="A+" required></td>
            <td><input type="number" step="0.1" min="0" max="10" class="form-control form-control-sm" name="intervals[${i}][gp]" value="${v.gp ?? ''}" placeholder="4.0" required></td>
            <td><input class="form-control form-control-sm" name="intervals[${i}][remarks]" value="${v.remarks ?? ''}" placeholder="Outstanding"></td>
            <td class="text-center"><a class="text-danger" href="#" onclick="this.closest('tr').remove(); gsbCoverage(); return false"><i class="bi bi-trash3"></i></a></td>
        </tr>`;
    }

    function gsbAddRow(v = {}) {
        const tbody = document.getElementById('gsbIntervals');
        tbody.insertAdjacentHTML('beforeend', rowHtml(tbody.children.length, v));
        gsbCoverage();
    }

    // Re-index rows + auto label + coverage indicator (0-100% without gaps).
    function gsbCoverage() {
        const rows = [...document.querySelectorAll('#gsbIntervals tr')];
        rows.forEach((tr, i) => {
            tr.querySelectorAll('input[name]').forEach(inp => {
                inp.name = inp.name.replace(/intervals\[\d+\]/, `intervals[${i}]`);
            });
            const from = tr.querySelector('input[name$="[from]"]').value;
            const to   = tr.querySelector('input[name$="[to]"]').value;
            tr.querySelector('[data-role="label"]').value = (from !== '' && to !== '') ? `${from}% to ${to}%` : '';
        });

        const spans = rows.map(tr => [parseFloat(tr.querySelector('input[name$="[from]"]').value), parseFloat(tr.querySelector('input[name$="[to]"]').value)])
            .filter(([a, b]) => !isNaN(a) && !isNaN(b)).sort((x, y) => x[0] - y[0]);
        const el = document.getElementById('gsbCover');
        if (!spans.length) { el.textContent = ''; return; }
        let gaps = [], overlaps = [];
        for (let k = 0; k < spans.length - 1; k++) {
            if (spans[k][1] < spans[k + 1][0]) gaps.push(`${spans[k][1]}–${spans[k + 1][0]}%`);
            if (spans[k][1] > spans[k + 1][0]) overlaps.push(`${spans[k + 1][0]}–${spans[k][1]}%`);
        }
        if (overlaps.length) { el.className = 'gsb-cover bad'; el.textContent = 'Overlap: ' + overlaps.join(', '); }
        else if (gaps.length) { el.className = 'gsb-cover bad'; el.textContent = 'Gap (→ NG): ' + gaps.join(', '); }
        else { el.className = 'gsb-cover ok'; el.textContent = `Covers ${spans[0][0]}%–${spans[spans.length - 1][1]}% ✓ (below ${spans[0][0]}% = NG)`; }
    }

    function gsbPickMeth(key) {
        document.getElementById('gsbMeth').value = key;
        document.querySelectorAll('.gsb-meth-card').forEach(c => c.classList.toggle('active', c.dataset.meth === key));
    }

    function gsbUseNeb() {
        document.getElementById('gsbIntervals').innerHTML = '';
        NEB.forEach(b => gsbAddRow({ from: b.from, to: b.to, grade: b.grade, gp: b.gp, remarks: b.remarks }));
        if (!document.getElementById('gsbName').value) document.getElementById('gsbName').value = 'NEB';
        if (!document.getElementById('gsbDesc').value) document.getElementById('gsbDesc').value = 'NEB standard letter grading (A+ to D, below 35% Not Graded)';
    }

    function gsbOpen(data = null) {
        document.getElementById('gsbForm').reset();
        document.getElementById('gsbIntervals').innerHTML = '';
        document.getElementById('gsbId').value = data?.id ?? '';
        document.getElementById('gsbTitle').textContent = data ? `Manage: ${data.name}` : 'Add New Grading System';
        if (data) {
            document.getElementById('gsbName').value = data.name ?? '';
            document.getElementById('gsbDesc').value = data.description ?? '';
            document.getElementById('gsbDefault').checked = !!data.is_default;
            (data.intervals?.length ? data.intervals : []).forEach(b => gsbAddRow(b));
            gsbPickMeth(data.methodology || 'credit_weighted');
        } else {
            gsbPickMeth('credit_weighted');
            gsbAddRow();
        }
        gsbCoverage();
        (gsbModal ??= new bootstrap.Modal(document.getElementById('gsbModal'))).show();
    }
</script>
@endsection
