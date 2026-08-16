@extends('tenant.sms.layouts.app')

@section('style')
<style>
    /* ── Marks Entry ────────────────────────────────────────────────────────
     *
     * The design language is Exam Master's, which the school built and likes:
     * sticky header and first column, a chip per component with its maximum,
     * live pass/fail colouring as you type, a per-student summary and a stats
     * strip across the top.
     *
     * One deliberate difference. Exam Master hard-codes two boxes per cell,
     * Theory and Internal, because V1's schema had exactly those two columns.
     * V2 stores components as a LIST, so the grid renders one column per
     * component — two for a theory/practical paper, four for Theory + Internal
     * + Practical + Attendance, one for a paper that is not split. Nothing here
     * knows how many there will be.
     */
    .me-wrap { --me-pass:#16a34a; --me-fail:#dc2626; --me-theory:#2563eb; --me-internal:#d97706; }

    .me-table { min-width:820px; border-collapse:separate; border-spacing:0; }
    .me-table thead th { position:sticky; top:0; z-index:5; background:#f8fafc; vertical-align:top; }
    .me-table th.me-stick, .me-table td.me-stick {
        position:sticky; left:0; z-index:4; background:#fff; box-shadow:1px 0 0 rgba(0,0,0,.06);
    }
    .me-table thead th.me-stick { z-index:6; background:#f8fafc; }

    .me-chip { display:inline-flex; align-items:center; gap:.25rem; font-size:.6rem; font-weight:700;
               padding:.12rem .4rem; border-radius:999px; letter-spacing:.02em; line-height:1.4;
               background:rgba(37,99,235,.12); color:var(--me-theory); }
    .me-chip.is-practical { background:rgba(217,119,6,.14); color:var(--me-internal); }
    .me-chip small { font-weight:600; opacity:.85; }

    .me-input { text-align:center; font-weight:700; font-variant-numeric:tabular-nums; width:88px; }
    .me-input.is-pass { border-color:var(--me-pass)!important; }
    .me-input.is-fail { border-color:var(--me-fail)!important; box-shadow:0 0 0 .12rem rgba(220,38,38,.16)!important; }
    .me-input.is-over { border-color:var(--me-fail)!important; background:rgba(220,38,38,.08);
                        box-shadow:0 0 0 .18rem rgba(220,38,38,.28)!important; }

    .me-flag { display:block; margin-top:.18rem; font-size:.58rem; font-weight:800; text-align:center;
               border-radius:6px; padding:.08rem .2rem; background:#f1f5f9; color:#64748b; }
    .me-flag.f-pass { background:rgba(22,163,74,.13); color:var(--me-pass); }
    .me-flag.f-fail { background:rgba(220,38,38,.13); color:var(--me-fail); }

    .me-sumcol { min-width:170px; }
    .me-sumrow { display:flex; justify-content:space-between; font-size:.76rem; padding:.2rem 0;
                 border-bottom:1px solid #eef2f7; }
    .me-sumrow span { color:#64748b; }
    .me-sumrow strong { font-variant-numeric:tabular-nums; }
    .me-bar { height:6px; border-radius:999px; background:#eef2f7; overflow:hidden; margin:.4rem 0 .2rem; }
    .me-bar > i { display:block; height:100%; width:0; background:linear-gradient(90deg,#2563eb,#16a34a);
                  transition:width .25s ease; }
    .me-badge { display:inline-flex; align-items:center; gap:.3rem; font-weight:800; font-size:.68rem;
                padding:.2rem .6rem; border-radius:999px; background:#eef2f7; color:#94a3b8; }
    .me-badge.r-pass { background:rgba(22,163,74,.14); color:var(--me-pass); }
    .me-badge.r-fail { background:rgba(220,38,38,.14); color:var(--me-fail); }

    .me-stats { display:flex; flex-wrap:wrap; gap:.6rem; }
    .me-stat  { flex:1; min-width:120px; background:#f8fafc; border:1px solid #eef2f7;
                border-radius:10px; padding:.55rem .7rem; }
    .me-stat .k { font-size:.62rem; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8; font-weight:700; }
    .me-stat .v { font-size:1.15rem; font-weight:800; font-variant-numeric:tabular-nums; }

    .me-meta { font-size:.7rem; color:#94a3b8; }
    .me-avatar { width:32px; height:32px; font-size:.72rem; }

    /* An absent row is visibly not a zero row — the invariant this module is
       built on, made visible rather than merely enforced. */
    tr.is-absent td { background:#fef2f2; }
    tr.is-absent .me-input { opacity:.35; pointer-events:none; }

    .me-subtabs .nav-link { font-size:.8rem; padding:.3rem .7rem; }

    /* ── Dark mode ────────────────────────────────────────────────────────── */
    html.dark .me-table thead th, html.dark .me-table thead th.me-stick { background:#16263b; color:rgba(255,255,255,.78); }
    html.dark .me-table td.me-stick { background:#0f1c2e; box-shadow:1px 0 0 rgba(255,255,255,.06); }
    html.dark .me-stat { background:rgba(255,255,255,.04); border-color:rgba(255,255,255,.08); }
    html.dark .me-flag { background:rgba(255,255,255,.06); color:rgba(255,255,255,.55); }
    html.dark .me-badge { background:rgba(255,255,255,.06); color:rgba(255,255,255,.5); }
    html.dark .me-sumrow { border-color:rgba(255,255,255,.08); }
    html.dark .me-bar { background:rgba(255,255,255,.08); }
    html.dark tr.is-absent td { background:rgba(220,38,38,.12); }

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
<div class="container-fluid">

    {{-- Same selector as the register, so moving between the two layouts does
         not mean learning a second way to choose a class. --}}
    <x-exam.selector
        :action="route('admin.assessment.entry', $assessment->id)"
        :classes="$classes"
        :sections="$sections"
        :class-id="$classId"
        :section-id="$sectionId"
        title="Search Marks Entry"
        load-text="Load Students"
        :hidden="['subject' => $subject->id]" />

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Marks Entry</h5>
            <div class="me-meta">{{ $assessment->name }} &middot; {{ $assessment->typeLabel() }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.assessment.entry', $assessment->id) }}?all=1"
               class="btn btn-sm btn-outline-primary">All subjects</a>

            @if ($canEnter && ! $locked)
                {{-- Typing 1,200 marks from paper is the job this module exists
                     to shorten, so the offer belongs on the screen where that
                     typing happens, not buried in a setup menu. --}}
                <a href="{{ route('admin.assessment.import', ['assessment' => $assessment->id, 'subject' => $subject->id]) }}"
                   class="btn btn-sm btn-outline-success">
                    <i class="bi bi-upload me-1"></i>Import from file
                </a>
            @endif

            <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-sm btn-outline-secondary">
                Back to assessment
            </a>
        </div>
    </div>

    @if ($locked && $canRequestCorrection)
        {{-- Entry is closed, which is exactly when a wrong mark gets noticed.
             Without this the teacher who spotted it has no route at all except
             finding an administrator and telling them, which leaves no record
             of who saw it, what it was, or why anybody agreed. --}}
        <details class="card border-warning mb-3">
            <summary class="card-body py-2 small fw-semibold" style="cursor:pointer;">
                <i class="bi bi-pencil-square me-1"></i>Found a wrong mark? Request a correction
            </summary>
            <div class="card-body border-top py-2">
                <form method="POST" action="{{ route('admin.assessment.corrections.store', $assessment->id) }}"
                      class="row g-2 align-items-end">
                    @csrf
                    <input type="hidden" name="assessment_subject_id" value="{{ $subject->id }}">

                    <div class="col-md-3">
                        <label class="form-label small mb-1">Student</label>
                        <select name="student_id" class="form-select form-select-sm" required>
                            <option value="">— choose —</option>
                            @foreach ($students as $s)
                                <option value="{{ $s->id }}">
                                    {{ $s->roll_number ? $s->roll_number.'. ' : '' }}{{ trim($s->name.' '.($s->last_name ?? '')) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($components->isNotEmpty())
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Paper</label>
                            <select name="assessment_component_id" class="form-select form-select-sm">
                                @foreach ($components as $component)
                                    <option value="{{ $component->id }}">{{ $component->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-md-2">
                        <label class="form-label small mb-1">Should be</label>
                        <select name="requested_status" class="form-select form-select-sm" required>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($value === 'entered')>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small mb-1">Mark</label>
                        <input type="number" step="0.01" min="0" name="requested_marks"
                               class="form-control form-control-sm" placeholder="leave blank if absent">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small mb-1">Why <span class="text-danger">*</span></label>
                        <input type="text" name="reason" class="form-control form-control-sm"
                               placeholder="e.g. addition error on page 3" required minlength="5">
                    </div>

                    <div class="col-12">
                        <button class="btn btn-sm btn-outline-warning">Send for review</button>
                        <span class="me-meta ms-2">Nothing changes until someone approves it.</span>
                    </div>
                </form>
            </div>
        </details>
    @endif

    @if ($locked)
        <div class="alert alert-warning py-2 small">
            @if ($assessment->entryIsLocked())
                <i class="bi bi-lock-fill me-1"></i>
                <strong>Mark entry was closed by the school.</strong>
                An administrator can reopen it from the assessment page.
            @else
                Results are <strong>{{ $assessment->status->label() }}</strong> — marks can no longer be edited.
                Use a correction on the assessment page instead.
            @endif
        </div>
    @endif

    {{-- Subject picker --}}
    <ul class="nav nav-pills me-subtabs mb-3 gap-1">
        @foreach ($subjects as $s)
            <li class="nav-item">
                <a class="nav-link {{ $s->id === $subject->id ? 'active' : '' }}"
                   href="{{ route('admin.assessment.entry', ['assessment' => $assessment->id, 'subject' => $s->id, 'class' => $classId, 'section' => $sectionId]) }}">
                    {{ $s->subject->name ?? ('Subject #'.$s->subject_id) }}
                </a>
            </li>
        @endforeach
    </ul>

    @php
        // The columns ARE the components. A theory/practical paper gets two, a
        // Theory + Internal + Attendance paper gets three, an unsplit one gets
        // a single "Marks" column. Nothing below counts on a particular number.
        $cols = $components->isNotEmpty()
            ? $components->map(fn ($c) => (object) [
                'key'   => 'c'.$c->id,
                'name'  => $c->name,
                'type'  => $c->component_type,
                'full'  => (float) $c->full_marks,
                'pass'  => $c->pass_marks !== null ? (float) $c->pass_marks : null,
              ])
            : collect([(object) [
                'key'   => 'value',
                'name'  => 'Marks',
                'type'  => 'theory',
                'full'  => $subject->effectiveFullMarks(),
                'pass'  => $subject->pass_marks !== null ? (float) $subject->pass_marks : null,
              ]]);

        $subjectFull = $cols->sum('full');
        $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    @endphp

    <form method="POST" action="{{ route('admin.assessment.entry.store', $assessment->id) }}" id="meForm">
        @csrf
        <input type="hidden" name="subject_id" value="{{ $subject->id }}">

        <div class="card border-0 shadow-sm">
            <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                <h6 class="mb-0 fw-semibold">
                    <i class="bi bi-pencil-square me-2 text-primary"></i>{{ $subject->subject->name ?? 'Subject' }}
                    <span class="me-meta ms-1">out of {{ $num($subjectFull) }}</span>
                </h6>
                <div class="d-flex flex-wrap gap-1">
                    @foreach ($cols as $col)
                        <span class="me-chip {{ $col->type === 'practical' ? 'is-practical' : '' }}">
                            {{ $col->name }} {{ $num($col->full) }}
                            @if ($col->pass) <small>pass {{ $num($col->pass) }}</small> @endif
                        </span>
                    @endforeach
                </div>
            </div>

            {{-- Live stats. Computed in the browser as you type, from the same
                 maxima the server enforces — this is a mirror of the work in
                 progress, never the official figure. --}}
            <div class="card-body border-bottom py-3">
                <div class="me-stats">
                    <div class="me-stat">
                        <div class="k"><i class="bi bi-ui-checks-grid me-1"></i>Entered</div>
                        <div class="v"><span id="meEntered">0</span><span class="text-muted fs-6 fw-normal">/<span id="meCells">0</span></span></div>
                    </div>
                    <div class="me-stat">
                        <div class="k"><i class="bi bi-check-circle me-1 text-success"></i>Passing</div>
                        <div class="v text-success" id="mePass">0</div>
                    </div>
                    <div class="me-stat">
                        <div class="k"><i class="bi bi-x-circle me-1 text-danger"></i>Below pass</div>
                        <div class="v text-danger" id="meFail">0</div>
                    </div>
                    <div class="me-stat">
                        <div class="k"><i class="bi bi-graph-up me-1"></i>Class average</div>
                        <div class="v" id="meAvg">—</div>
                    </div>
                    <div class="me-stat d-flex align-items-center">
                        <div class="small text-muted">
                            <i class="bi bi-lightbulb me-1 text-warning"></i>
                            Press <kbd>Enter</kbd> to drop to the next student in the same column.
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0 me-table">
                        <thead>
                            <tr class="text-uppercase text-secondary" style="font-size:.7rem;letter-spacing:.04em;">
                                <th class="ps-3 me-stick" style="min-width:210px;">Student</th>
                                @foreach ($cols as $col)
                                    <th class="text-center" style="min-width:120px;">
                                        {{ $col->name }}
                                        <div class="me-meta">max {{ $num($col->full) }}</div>
                                    </th>
                                @endforeach
                                <th style="min-width:150px;">Status</th>
                                <th class="text-center me-sumcol">Summary</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($students as $student)
                            @php
                                $rows      = $existing[$student->id] ?? collect();
                                $rowStatus = optional($rows->first())->status?->value ?? 'not_entered';
                                $absentish = in_array($rowStatus, ['absent','exempt','na','withheld'], true);
                            @endphp
                            <tr class="me-row {{ $absentish ? 'is-absent' : '' }}" data-full="{{ $subjectFull }}">
                                <td class="ps-3 me-stick">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0 me-avatar">
                                            {{ strtoupper(substr($student->name, 0, 1)) }}{{ strtoupper(substr($student->last_name ?? '', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-semibold small">{{ trim($student->name.' '.($student->last_name ?? '')) }}</div>
                                            <div class="me-meta">
                                                @if ($student->roll_number) Roll {{ $student->roll_number }} &middot; @endif
                                                {{ $student->admission_number }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                @foreach ($cols as $col)
                                    @php
                                        $entry = $col->key === 'value'
                                            ? ($rows[0] ?? null)
                                            : ($rows[(int) substr($col->key, 1)] ?? null);
                                    @endphp
                                    <td class="text-center">
                                        <input type="number" step="0.01" min="0" max="{{ $col->full }}"
                                               class="form-control form-control-sm d-inline-block me-input"
                                               data-full="{{ $col->full }}"
                                               data-pass="{{ $col->pass ?? '' }}"
                                               name="rows[{{ $student->id }}][{{ $col->key }}]"
                                               value="{{ $entry && $entry->obtained !== null ? $num($entry->obtained) : '' }}"
                                               @disabled($locked || ! $canEnter)>
                                        @if ($col->pass)
                                            <span class="me-flag">≥ {{ $num($col->pass) }}</span>
                                        @endif
                                    </td>
                                @endforeach

                                <td>
                                    {{-- Blank is "not entered", which is not a zero
                                         and not an absence. Three different facts,
                                         and the school needs all three. --}}
                                    <select name="rows[{{ $student->id }}][status]"
                                            class="form-select form-select-sm me-status"
                                            @disabled($locked || ! $canEnter)>
                                        @foreach ($statuses as $value => $label)
                                            <option value="{{ $value }}" @selected($rowStatus === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>

                                <td class="me-sumcol">
                                    <div class="me-sumrow"><span>Total</span><strong class="me-total">—</strong></div>
                                    <div class="me-sumrow"><span>Percent</span><strong class="me-pct">—</strong></div>
                                    <div class="me-bar"><i></i></div>
                                    <span class="me-badge me-verdict">not entered</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $cols->count() + 3 }}" class="text-center text-muted py-4">
                                    No students found for this assessment's classes.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if (! $locked && $canEnter && $students->isNotEmpty())
                <div class="card-body border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="me-meta">
                        A blank cell means “not entered yet”. Record an absence with the status column —
                        never type 0 for one.
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.assessment.show', $assessment->id) }}" class="btn btn-outline-secondary">Done</a>
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Save marks
                        </button>
                    </div>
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
</div>
@endsection

@section('script')
<script>
/* ── Marks Entry, live ───────────────────────────────────────────────────────
 *
 * Everything here is a MIRROR of work in progress, never the official figure.
 * The totals, the pass flags and the class average are recomputed by the
 * engine on the server when results are calculated; showing them as you type
 * only shortens the loop between typing a wrong number and noticing it.
 *
 * That distinction matters: nothing below is allowed to decide anything. A
 * cell that looks red still saves, and a mark above the maximum is refused by
 * EntryService whatever this file thinks.
 */
(function () {
    var form = document.getElementById('meForm');
    if (!form) { return; }

    var rows = Array.prototype.slice.call(form.querySelectorAll('tr.me-row'));

    function num(v) {
        var n = parseFloat(v);
        return isNaN(n) ? null : n;
    }

    function tidy(n) {
        return (Math.round(n * 100) / 100).toString();
    }

    /* One row: colour each cell, then total the row and give it a verdict. */
    function paintRow(row) {
        var inputs  = row.querySelectorAll('.me-input');
        var status  = row.querySelector('.me-status');
        var absent  = status && ['absent', 'exempt', 'na', 'withheld'].indexOf(status.value) !== -1;

        row.classList.toggle('is-absent', !!absent);

        var total = 0, typed = 0;

        inputs.forEach(function (input) {
            var flag = input.parentNode.querySelector('.me-flag');
            var full = parseFloat(input.dataset.full);
            var pass = input.dataset.pass === '' ? null : parseFloat(input.dataset.pass);
            var val  = num(input.value);

            input.classList.remove('is-pass', 'is-fail', 'is-over');
            if (flag) { flag.classList.remove('f-pass', 'f-fail'); }

            if (val === null || absent) { return; }

            typed++;
            total += val;

            // Over the maximum is the one thing worth shouting about: the save
            // will refuse it, and finding that out now beats finding out after
            // typing forty more.
            if (val > full) {
                input.classList.add('is-over');
                return;
            }

            if (pass === null) { return; }

            if (val >= pass) {
                input.classList.add('is-pass');
                if (flag) { flag.classList.add('f-pass'); }
            } else {
                input.classList.add('is-fail');
                if (flag) { flag.classList.add('f-fail'); }
            }
        });

        var full    = parseFloat(row.dataset.full) || 0;
        var totalEl = row.querySelector('.me-total');
        var pctEl   = row.querySelector('.me-pct');
        var barEl   = row.querySelector('.me-bar > i');
        var badge   = row.querySelector('.me-verdict');

        badge.classList.remove('r-pass', 'r-fail');

        if (absent) {
            totalEl.textContent = '—';
            pctEl.textContent   = '—';
            barEl.style.width   = '0%';
            // Named, not blanked: an absence is a fact the school records, and
            // a dash alone would read as "nobody has got to this yet".
            badge.textContent = status.options[status.selectedIndex].text;
            return;
        }

        if (!typed) {
            totalEl.textContent = '—';
            pctEl.textContent   = '—';
            barEl.style.width   = '0%';
            badge.textContent   = 'not entered';
            return;
        }

        var pct = full > 0 ? (total / full) * 100 : null;

        totalEl.textContent = tidy(total) + ' / ' + tidy(full);
        pctEl.textContent   = pct === null ? '—' : tidy(pct) + '%';
        barEl.style.width   = Math.max(0, Math.min(100, pct || 0)) + '%';

        // A row is only judged once every column has a number — half a paper
        // is not a fail, it is an unfinished row.
        var complete = typed === inputs.length;
        var passing  = true;

        inputs.forEach(function (input) {
            var pass = input.dataset.pass === '' ? null : parseFloat(input.dataset.pass);
            var val  = num(input.value);
            if (pass !== null && (val === null || val < pass)) { passing = false; }
        });

        if (!complete) {
            badge.textContent = 'in progress';
            return;
        }

        badge.textContent = passing ? 'passing' : 'below pass';
        badge.classList.add(passing ? 'r-pass' : 'r-fail');
    }

    function paintAll() {
        var cells = 0, entered = 0, passing = 0, failing = 0, pctSum = 0, pctCount = 0;

        rows.forEach(function (row) {
            paintRow(row);

            var inputs = row.querySelectorAll('.me-input');
            var status = row.querySelector('.me-status');
            var absent = status && ['absent', 'exempt', 'na', 'withheld'].indexOf(status.value) !== -1;

            cells += inputs.length;
            if (absent) { return; }

            var typed = 0, total = 0;
            inputs.forEach(function (input) {
                var v = num(input.value);
                if (v !== null) { typed++; total += v; }
            });

            entered += typed;

            if (typed === inputs.length && inputs.length > 0) {
                var full = parseFloat(row.dataset.full) || 0;
                if (full > 0) { pctSum += (total / full) * 100; pctCount++; }

                var ok = true;
                inputs.forEach(function (input) {
                    var pass = input.dataset.pass === '' ? null : parseFloat(input.dataset.pass);
                    var v = num(input.value);
                    if (pass !== null && (v === null || v < pass)) { ok = false; }
                });
                ok ? passing++ : failing++;
            }
        });

        document.getElementById('meCells').textContent   = cells;
        document.getElementById('meEntered').textContent = entered;
        document.getElementById('mePass').textContent    = passing;
        document.getElementById('meFail').textContent    = failing;
        // No completed rows means no average — not 0%, which would read as a
        // class that scored nothing.
        document.getElementById('meAvg').textContent = pctCount ? tidy(pctSum / pctCount) + '%' : '—';
    }

    form.addEventListener('input',  paintAll);
    form.addEventListener('change', paintAll);

    /* Enter drops to the same column of the next student — how anybody copying
     * from a paper mark sheet actually works, one column at a time. */
    form.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || !e.target.classList.contains('me-input')) { return; }

        e.preventDefault();   // and never submit the form by accident

        var row  = e.target.closest('tr.me-row');
        var cell = Array.prototype.indexOf.call(row.querySelectorAll('.me-input'), e.target);
        var next = rows[rows.indexOf(row) + 1];

        if (!next) { return; }

        var target = next.querySelectorAll('.me-input')[cell];
        if (target) { target.focus(); target.select(); }
    });

    paintAll();

    /* Paging away from typed-but-unsaved marks loses them without a word. */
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
