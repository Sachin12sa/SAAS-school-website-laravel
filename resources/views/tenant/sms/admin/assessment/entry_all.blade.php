@extends('tenant.sms.layouts.app')
@php $header_title = 'Marks Register'; @endphp

@section('style')
<style>
    /* ── Marks Register ─────────────────────────────────────────────────────
     *
     * Same language as the per-subject grid, tuned for the widest screen in the
     * module: every student down, every subject across. The per-cell verdict is
     * a border colour rather than a badge — there is no room for words in a
     * cell that is one of twelve.
     */
    .me-wrap { --me-pass:#16a34a; --me-fail:#dc2626; --me-theory:#2563eb; --me-internal:#d97706; }

    .me-table { font-size:.82rem; border-collapse:separate; border-spacing:0; }
    .me-table thead th { position:sticky; top:0; z-index:5; background:#f8fafc;
                         font-size:.7rem; letter-spacing:.03em; color:#64748b; vertical-align:top; }
    .me-table thead th.me-stick { z-index:6; }
    .me-table td.me-stick, .me-table th.me-stick { position:sticky; left:0; background:#fff;
                                                   box-shadow:1px 0 0 rgba(0,0,0,.06); }
    .me-table td, .me-table th { padding:.4rem .5rem; vertical-align:middle; }

    .me-subhead { display:flex; gap:.2rem; justify-content:center; flex-wrap:wrap; margin-top:.3rem; }
    .me-chip { display:inline-flex; align-items:center; gap:.2rem; font-size:.58rem; font-weight:700;
               padding:.1rem .35rem; border-radius:999px; line-height:1.4;
               background:rgba(37,99,235,.12); color:var(--me-theory); }
    .me-chip.is-practical { background:rgba(217,119,6,.14); color:var(--me-internal); }
    .me-chip small { font-weight:600; opacity:.85; }

    .me-cell { width:66px; text-align:center; font-weight:700; font-variant-numeric:tabular-nums; }
    .me-cell.is-pass { border-color:var(--me-pass)!important; }
    .me-cell.is-fail { border-color:var(--me-fail)!important; box-shadow:0 0 0 .1rem rgba(220,38,38,.16)!important; }
    .me-cell.is-over { border-color:var(--me-fail)!important; background:rgba(220,38,38,.10);
                       box-shadow:0 0 0 .16rem rgba(220,38,38,.26)!important; }

    /* An absent cell is visibly not a zero cell. */
    .me-subcell.is-absent { background:#fef2f2; }
    .me-subcell.is-absent .me-cell { opacity:.35; pointer-events:none; }

    .me-meta { font-size:.7rem; color:#94a3b8; }

    .me-sumcol { min-width:150px; background:#f8fafc; }
    .me-sumrow { display:flex; justify-content:space-between; font-size:.72rem; padding:.15rem 0;
                 border-bottom:1px solid #eef2f7; }
    .me-sumrow span { color:#64748b; }
    .me-sumrow strong { font-variant-numeric:tabular-nums; }
    .me-bar { height:5px; border-radius:999px; background:#eef2f7; overflow:hidden; margin:.35rem 0 .2rem; }
    .me-bar > i { display:block; height:100%; width:0; background:linear-gradient(90deg,#2563eb,#16a34a);
                  transition:width .25s ease; }
    .me-badge { display:inline-flex; font-weight:800; font-size:.62rem; padding:.15rem .5rem;
                border-radius:999px; background:#eef2f7; color:#94a3b8; }
    .me-badge.r-pass { background:rgba(22,163,74,.14); color:var(--me-pass); }
    .me-badge.r-fail { background:rgba(220,38,38,.14); color:var(--me-fail); }

    .me-stats { display:flex; flex-wrap:wrap; gap:.6rem; }
    .me-stat  { flex:1; min-width:120px; background:#f8fafc; border:1px solid #eef2f7;
                border-radius:10px; padding:.55rem .7rem; }
    .me-stat .k { font-size:.62rem; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8; font-weight:700; }
    .me-stat .v { font-size:1.15rem; font-weight:800; font-variant-numeric:tabular-nums; }

    /* ── Dark mode ────────────────────────────────────────────────────────── */
    html.dark .me-table thead th, html.dark .me-table thead th.me-stick,
    html.dark .me-table td.me-stick, html.dark .me-sumcol { background:#16263b; color:rgba(255,255,255,.78); }
    html.dark .me-table td.me-stick { box-shadow:1px 0 0 rgba(255,255,255,.06); }
    html.dark .me-stat { background:rgba(255,255,255,.04); border-color:rgba(255,255,255,.08); }
    html.dark .me-badge { background:rgba(255,255,255,.06); color:rgba(255,255,255,.5); }
    html.dark .me-sumrow { border-color:rgba(255,255,255,.08); }
    html.dark .me-bar { background:rgba(255,255,255,.08); }
    html.dark .me-subcell.is-absent { background:rgba(220,38,38,.12); }

    /* Renaming the stylesheet's prefix orphaned .mk-meta, which then fell back
       to the body colour — near-black text on a dark background, invisible.
       Kept as an alias so any markup still carrying the old name stays
       readable rather than silently disappearing. */
    .mk-meta, .mk-max { font-size:.7rem; color:#94a3b8; }

    /* ── Phones ─────────────────────────────────────────────────────────────
     *
     * The grid is a wide table and stays one on a phone — a marks register
     * collapsed into stacked cards loses the column alignment that makes it
     * readable, and entering marks means comparing down a column. So it
     * scrolls sideways, and the things that would make that painful are fixed
     * instead:
     *
     *   - the student column stays stuck to the left, so you never lose track
     *     of whose row you are in while scrolling right
     *   - the stats strip stops being a row of five and becomes two per line
     *   - inputs grow to 16px, below which iOS zooms the whole page on focus
     *     and leaves the user stranded mid-table
     */
    @media (max-width: 767.98px) {
        .me-stats { gap:.4rem; }
        .me-stat  { flex:1 1 calc(50% - .4rem); min-width:0; padding:.45rem .55rem; }
        .me-stat .v { font-size:1rem; }
        /* The keyboard hint is desktop-only advice; a phone has no Enter key
           worth mentioning and the space is better spent on the grid. */
        .me-stat.d-flex { display:none !important; }

        .me-table th.me-stick, .me-table td.me-stick { min-width:150px !important; }
        .me-table td, .me-table th { padding:.35rem .4rem; }

        /* 16px: anything smaller and iOS zooms the page on focus. */
        .me-input, .me-cell { font-size:16px; width:72px; }
        .me-sumcol { min-width:130px; }
        .me-avatar { display:none; }
        .me-subtabs { flex-wrap:nowrap; overflow-x:auto; padding-bottom:.25rem; }
        .me-subtabs .nav-link { white-space:nowrap; }
    }
</style>
@endsection

@section('content')
<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid me-wrap">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold">Marks Register</h4>
                        <span class="text-muted small">{{ $assessment->name }} — every subject, one row per student</span>
                    </div>
                </div>
                <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back
                </a>
            </div>
        </div>
    </div>

    <div class="app-content">
        <div class="container-fluid">

            @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
            @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

            {{-- Exam → Class → Section → Load, the same component every other
                 work screen in Examination uses. --}}
            <x-exam.selector
                :action="route('admin.assessment.entry', $assessment->id)"
                :classes="$classes"
                :sections="$sections"
                :class-id="$classId"
                :section-id="$sectionId"
                title="Search Marks Register"
                load-text="Load Students"
                :hidden="['all' => 1]" />

            <div class="d-flex justify-content-end mb-3">
                <a href="{{ route('admin.assessment.entry', $assessment->id) }}"
                   class="btn btn-sm btn-outline-secondary">One subject at a time</a>
            </div>

            @if ($locked)
                <div class="alert alert-warning py-2">
                    @if ($assessment->entryIsLocked())
                        <i class="bi bi-lock-fill me-1"></i>
                        Mark entry was closed by the school. An administrator can reopen it from the
                        assessment page.
                    @else
                        Entry is closed — these results have been verified. Changing a mark now needs
                        an authorised correction.
                    @endif
                </div>
            @endif

            @if ($splitSubjects->isNotEmpty())
                <div class="alert alert-light border py-2 px-3" style="font-size:.8rem">
                    <strong>{{ $splitSubjects->count() }} subject(s) are split into more than three parts</strong>
                    and are entered on their own grid, where there is room to read them:
                    @foreach ($splitSubjects as $s)
                        <a href="{{ route('admin.assessment.entry', $assessment->id) }}?subject={{ $s->id }}"
                           class="text-decoration-none">{{ $s->subject->name ?? ('Subject #'.$s->subject_id) }}</a>{{ ! $loop->last ? ' · ' : '' }}
                    @endforeach
                </div>
            @endif

            @if ($students->isEmpty())
                <div class="card border-0 shadow-sm"><div class="card-body text-center py-5 text-muted">
                    No students in this assessment's classes.
                </div></div>
            @elseif ($subjects->isEmpty())
                <div class="card border-0 shadow-sm"><div class="card-body text-center py-5 text-muted">
                    No subjects to show here.
                </div></div>
            @else
                <form method="POST" action="{{ route('admin.assessment.entry.store-all', $assessment->id) }}"
                      id="meRegisterForm">
                    @csrf
                    <div class="card border-0 shadow-sm">

                        {{-- Live counts. On the widest screen in the module,
                             "how much is left" is the question you cannot answer
                             by looking. --}}
                        <div class="card-body border-bottom py-3">
                            <div class="me-stats">
                                <div class="me-stat">
                                    <div class="k"><i class="bi bi-ui-checks-grid me-1"></i>Cells entered</div>
                                    <div class="v"><span id="meEntered">0</span><span class="text-muted fs-6 fw-normal">/<span id="meCells">0</span></span></div>
                                </div>
                                <div class="me-stat">
                                    <div class="k"><i class="bi bi-person-check me-1 text-success"></i>Students complete</div>
                                    <div class="v text-success"><span id="meRowsDone">0</span><span class="text-muted fs-6 fw-normal">/<span id="meRowsTotal">0</span></span></div>
                                </div>
                                <div class="me-stat d-flex align-items-center">
                                    <div class="small text-muted">
                                        <i class="bi bi-lightbulb me-1 text-warning"></i>
                                        Press <kbd>Enter</kbd> to drop to the next student in the same column.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive" style="max-height:70vh">
                            <table class="table table-bordered table-hover me-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3 me-stick" style="min-width:180px;">Student</th>
                                        @foreach ($subjects as $subject)
                                            @php
                                                // One chip per component, whatever the school's scheme
                                                // turned out to be. A subject with Theory + Internal +
                                                // Attendance shows three; an unsplit one shows its total.
                                                $cols = $subject->components->sortBy('sort_order')->values();
                                                $n = fn ($v) => $v === null ? null : rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
                                            @endphp
                                            <th class="text-center" style="min-width:{{ max(130, 70 * max(1, $cols->count())) }}px;">
                                                <div class="fw-semibold small">{{ $subject->subject->name ?? ('Subject #'.$subject->subject_id) }}</div>
                                                <div class="me-subhead">
                                                    @forelse ($cols as $col)
                                                        <span class="me-chip {{ $col->component_type === 'practical' ? 'is-practical' : '' }}">
                                                            {{ $col->name }} {{ $n($col->full_marks) }}
                                                            @if ($col->pass_marks !== null)<small>≥{{ $n($col->pass_marks) }}</small>@endif
                                                        </span>
                                                    @empty
                                                        <span class="me-chip">Marks {{ $n($subject->effectiveFullMarks()) }}</span>
                                                    @endforelse
                                                </div>
                                            </th>
                                        @endforeach
                                        <th class="text-center me-sumcol">Summary</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($students as $student)
                                        <tr data-row>
                                            <td class="ps-3 me-stick">
                                                <div class="fw-semibold">{{ trim($student->name.' '.$student->last_name) }}</div>
                                                <div class="me-meta">
                                                    @if ($student->roll_number) Roll {{ $student->roll_number }} @endif
                                                    @if ($student->admission_number) &middot; {{ $student->admission_number }} @endif
                                                </div>
                                            </td>

                                            @foreach ($subjects as $subject)
                                                @php
                                                    $cols  = $subject->components->sortBy('sort_order')->values();
                                                    $rows  = $existing[$student->id][$subject->id] ?? collect();
                                                    $entryFor = fn ($componentId) => $rows->first(
                                                        fn ($r) => (int) ($r->assessment_component_id ?? 0) === (int) $componentId
                                                    );
                                                    $val = fn ($e) => $e && $e->obtained !== null
                                                        ? rtrim(rtrim(number_format((float) $e->obtained, 2), '0'), '.') : '';
                                                    $any = $rows->first();
                                                    $subjectFull = $cols->isNotEmpty()
                                                        ? (float) $cols->sum('full_marks')
                                                        : $subject->effectiveFullMarks();
                                                @endphp
                                                <td class="text-center me-subcell" data-full="{{ $subjectFull }}">
                                                    <div class="d-flex gap-1 justify-content-center">
                                                        @forelse ($cols as $col)
                                                            <input type="number" step="0.01" min="0" max="{{ $col->full_marks }}"
                                                                   class="form-control form-control-sm me-cell mk"
                                                                   data-full="{{ $col->full_marks }}"
                                                                   data-pass="{{ $col->pass_marks !== null ? (float) $col->pass_marks : '' }}"
                                                                   name="cells[{{ $student->id }}][{{ $subject->id }}][c{{ $col->id }}]"
                                                                   value="{{ $val($entryFor($col->id)) }}"
                                                                   title="{{ $col->name }}" {{ $locked || ! $canEnter ? 'disabled' : '' }}>
                                                        @empty
                                                            <input type="number" step="0.01" min="0" max="{{ $subjectFull }}"
                                                                   class="form-control form-control-sm me-cell mk"
                                                                   data-full="{{ $subjectFull }}" data-pass=""
                                                                   name="cells[{{ $student->id }}][{{ $subject->id }}][value]"
                                                                   value="{{ $val($entryFor(0)) }}"
                                                                   {{ $locked || ! $canEnter ? 'disabled' : '' }}>
                                                        @endforelse
                                                    </div>
                                                    {{-- Absent and exempt are statuses, not marks. Recording
                                                         either as a zero is the mistake the whole entry model
                                                         exists to prevent. --}}
                                                    <select name="cells[{{ $student->id }}][{{ $subject->id }}][status]"
                                                            class="form-select form-select-sm mt-1 mx-auto me-substatus"
                                                            style="font-size:.64rem;max-width:100%"
                                                            {{ $locked || ! $canEnter ? 'disabled' : '' }}>
                                                        @foreach ($statuses as $value => $label)
                                                            <option value="{{ $value }}" @selected($any && $any->status->value === $value)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                            @endforeach

                                            <td class="me-sumcol">
                                                <div class="me-sumrow"><span>Total</span><strong class="me-total">—</strong></div>
                                                <div class="me-sumrow"><span>Percent</span><strong class="me-pct">—</strong></div>
                                                <div class="me-bar"><i></i></div>
                                                <span class="me-badge me-verdict">not entered</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($canEnter && ! $locked)
                            <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="me-meta">
                                    One bad cell is refused on its own; the rest of the register still saves.
                                </div>
                                <button class="btn btn-primary fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i>Submit all marks
                                </button>
                            </div>
                        @endif
                    </div>
                </form>

        {{-- Paging is OUTSIDE the form on purpose: a pager link is a GET, and
             putting it inside would tempt a browser into submitting the grid.
             Marks on this page are saved by the button above; the warning below
             is what stops a half-typed page being lost to a page change. --}}
        @if ($students->hasPages())
            <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                <div class="me-meta">
                    Showing {{ $students->firstItem() }}–{{ $students->lastItem() }}
                    of {{ $students->total() }} students.
                    <strong>Save this page before moving to the next.</strong>
                </div>
                {{ $students->links() }}
            </div>
        @endif
            @endif

        </div>
    </div>
</main>
@endsection

@section('script')
<script>
/* ── Marks Register, live ────────────────────────────────────────────────────
 *
 * Same discipline as the per-subject grid: everything here MIRRORS work in
 * progress and decides nothing. The engine recomputes every figure server-side
 * when results are calculated; showing them while typing only shortens the loop
 * between entering a wrong number and noticing it.
 *
 * The register is the wider screen — every student against every subject — so
 * the per-cell verdict is a colour rather than a badge. There is no room for
 * words in a cell that is one of twelve across.
 */
(function () {
    // By ID, never by [method="POST"]: the layout's own logout form is a POST
    // form and comes first in the document, so a loose selector binds every
    // listener to it and the grid silently does nothing.
    var form = document.getElementById('meRegisterForm');
    if (!form) { return; }

    var rows = Array.prototype.slice.call(form.querySelectorAll('tbody tr'));

    function num(v) { var n = parseFloat(v); return isNaN(n) ? null : n; }
    function tidy(n) { return (Math.round(n * 100) / 100).toString(); }

    function paintRow(row) {
        var grand = 0, grandFull = 0, typedAny = false, complete = true;

        row.querySelectorAll('.me-subcell').forEach(function (cell) {
            var inputs = cell.querySelectorAll('.me-cell');
            var status = cell.querySelector('.me-substatus');
            var absent = status && ['absent', 'exempt', 'na', 'withheld'].indexOf(status.value) !== -1;

            cell.classList.toggle('is-absent', !!absent);

            var typed = 0, total = 0;

            inputs.forEach(function (input) {
                var full = parseFloat(input.dataset.full);
                var pass = input.dataset.pass === '' ? null : parseFloat(input.dataset.pass);
                var val  = num(input.value);

                input.classList.remove('is-pass', 'is-fail', 'is-over');

                if (val === null || absent) { return; }

                typed++; total += val;

                // Over the maximum will be refused on save. Finding that out now
                // beats finding out after typing another forty.
                if (val > full) { input.classList.add('is-over'); return; }
                if (pass === null) { return; }
                input.classList.add(val >= pass ? 'is-pass' : 'is-fail');
            });

            if (absent) { return; }          // excluded, never counted as zero

            if (typed > 0) { typedAny = true; }
            if (typed !== inputs.length) { complete = false; }

            grand     += total;
            grandFull += parseFloat(cell.dataset.full) || 0;
        });

        var totalEl = row.querySelector('.me-total');
        var pctEl   = row.querySelector('.me-pct');
        var barEl   = row.querySelector('.me-bar > i');
        var badge   = row.querySelector('.me-verdict');
        if (!totalEl) { return; }

        badge.classList.remove('r-pass', 'r-fail');

        if (!typedAny) {
            totalEl.textContent = '—';
            pctEl.textContent   = '—';
            barEl.style.width   = '0%';
            badge.textContent   = 'not entered';
            return;
        }

        var pct = grandFull > 0 ? (grand / grandFull) * 100 : null;

        totalEl.textContent = tidy(grand) + ' / ' + tidy(grandFull);
        pctEl.textContent   = pct === null ? '—' : tidy(pct) + '%';
        barEl.style.width   = Math.max(0, Math.min(100, pct || 0)) + '%';

        // A register row spans every subject, so "in progress" is the honest
        // state until the whole row is filled — one blank subject is not a fail.
        badge.textContent = complete ? 'complete' : 'in progress';
        if (complete) { badge.classList.add('r-pass'); }
    }

    function paintAll() {
        var cells = 0, entered = 0, done = 0;

        rows.forEach(function (row) {
            paintRow(row);

            row.querySelectorAll('.me-cell').forEach(function (input) {
                cells++;
                if (num(input.value) !== null) { entered++; }
            });

            if (row.querySelector('.me-verdict') &&
                row.querySelector('.me-verdict').textContent === 'complete') { done++; }
        });

        var set = function (id, v) { var el = document.getElementById(id); if (el) { el.textContent = v; } };
        set('meCells', cells);
        set('meEntered', entered);
        set('meRowsDone', done);
        set('meRowsTotal', rows.length);
    }

    form.addEventListener('input',  paintAll);
    form.addEventListener('change', paintAll);

    /* Enter drops to the same column of the next student — how anybody copying
     * from a paper mark sheet works, one column at a time. */
    form.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || !e.target.classList.contains('me-cell')) { return; }
        e.preventDefault();

        var row  = e.target.closest('tr');
        var all  = Array.prototype.slice.call(row.querySelectorAll('.me-cell'));
        var idx  = all.indexOf(e.target);
        var next = rows[rows.indexOf(row) + 1];
        if (!next) { return; }

        var target = next.querySelectorAll('.me-cell')[idx];
        if (target) { target.focus(); target.select(); }
    });

    paintAll();

    var dirty = false;
    form.addEventListener('input', function () { dirty = true; });
    form.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) {
        if (!dirty) { return; }
        e.preventDefault();
        e.returnValue = '';
    });
})();
</script>
@endsection
