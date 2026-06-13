@extends('tenant.sms.layouts.app')

@section('content')
@php
    $stepStates = [
        1 => $status['session'],
        2 => $status['classes'],
        3 => $status['fees'],
    ];
    $stepLabels = [1 => 'Academic Session', 2 => 'Classes & Sections', 3 => 'Fee Types'];
@endphp

<main class="app-main">
    <div class="app-content py-4">
        <div class="container" style="max-width: 880px;">

            {{-- ── Header ─────────────────────────────────────────────── --}}
            <div class="text-center mb-4">
                <h3 class="fw-bold mb-1">
                    <i class="bi bi-stars text-primary me-2"></i>Welcome to {{ tenant('name') }}
                </h3>
                <p class="text-muted mb-0">
                    Let's set up your school in three quick steps. Everything here can be changed later from the admin menus.
                </p>
            </div>

            {{-- ── Flash ──────────────────────────────────────────────── --}}
            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ── Stepper (theme-aware — readable in light & dark) ─────── --}}
            <style>
                .ob-stepper .ob-step { display:inline-flex; align-items:center; gap:.5rem; text-decoration:none;
                    padding:.5rem .9rem; border-radius:999px; transition:border-color .15s, background .15s;
                    border:1px solid var(--vs-glass-border, #e2e8f0); background:var(--vs-glass-bg, #ffffff); }
                .ob-stepper .ob-step-label { font-size:.8rem; font-weight:600; color:var(--vs-text-secondary, #475569); }
                .ob-stepper .ob-step-badge { width:22px; height:22px; border-radius:50%; flex:none;
                    display:inline-flex; align-items:center; justify-content:center; font-size:.72rem; font-weight:700;
                    background:#94a3b8; color:#fff; }
                .ob-stepper .ob-step.is-active { border-color:var(--vs-teal, #0d9488);
                    background:color-mix(in srgb, var(--vs-teal, #0d9488) 14%, transparent); }
                .ob-stepper .ob-step.is-active .ob-step-label { color:var(--vs-teal, #0d9488); }
                .ob-stepper .ob-step.is-active .ob-step-badge { background:var(--vs-teal, #0d9488); }
                .ob-stepper .ob-step.is-done .ob-step-badge { background:#16a34a; }
                .ob-stepper .ob-step-sep { color:var(--vs-text-muted, #94a3b8); }
            </style>
            <div class="d-flex justify-content-center align-items-center gap-2 mb-4 ob-stepper flex-wrap">
                @foreach ($stepLabels as $n => $label)
                    <a href="{{ route('admin.onboarding.show', ['step' => $n]) }}"
                       class="ob-step {{ $step === $n ? 'is-active' : '' }} {{ $stepStates[$n] ? 'is-done' : '' }}">
                        <span class="ob-step-badge">
                            @if ($stepStates[$n]) <i class="bi bi-check-lg"></i> @else {{ $n }} @endif
                        </span>
                        <span class="ob-step-label">{{ $label }}</span>
                    </a>
                    @if (! $loop->last)
                        <i class="bi bi-chevron-right ob-step-sep small"></i>
                    @endif
                @endforeach
            </div>

            {{-- ════ STEP 1 — Academic Session ═════════════════════════ --}}
            @if ($step === 1)
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-1"><i class="bi bi-calendar3 me-2 text-primary"></i>Create your academic session</h5>
                    <p class="text-muted small mb-4">
                        The academic year all students, classes and fees belong to — e.g. <strong>2081/82</strong>.
                        It will be set as the current session.
                    </p>

                    @if ($status['session'])
                        <div class="alert alert-success py-2 small">
                            <i class="bi bi-check-circle me-1"></i>A current session already exists — continue to the next step.
                        </div>
                        <div class="text-end">
                            <a href="{{ route('admin.onboarding.show', ['step' => 2]) }}" class="btn btn-primary">
                                Next: Classes <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    @else
                    <form method="POST" action="{{ route('admin.onboarding.session') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Session name <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ old('name') }}" maxlength="20" required
                                       class="form-control" placeholder="2081/82">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold small">Label <span class="text-muted">(optional)</span></label>
                                <input type="text" name="label" value="{{ old('label') }}" maxlength="100"
                                       class="form-control" placeholder="Academic Year 2081/82 BS">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Start date <span class="text-muted">(optional)</span></label>
                                <input type="date" name="start_date" value="{{ old('start_date') }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">End date <span class="text-muted">(optional)</span></label>
                                <input type="date" name="end_date" value="{{ old('end_date') }}" class="form-control">
                            </div>
                        </div>
                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-primary px-4">
                                Create session & continue <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </form>
                    @endif
                </div>
            </div>
            @endif

            {{-- ════ STEP 2 — Classes & Sections ═══════════════════════ --}}
            @if ($step === 2)
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-1"><i class="bi bi-grid-3x3-gap me-2 text-primary"></i>Add your classes</h5>
                    <p class="text-muted small mb-3">
                        One row per class. Tap a section chip to add it (or type them comma-separated, e.g.
                        <code>A, B</code>) — leave blank for none.
                    </p>

                    <button type="button" id="preset-btn" class="btn btn-outline-primary btn-sm mb-3">
                        <i class="bi bi-magic me-1"></i>Use Nepali school preset (Nursery – Class 10)
                    </button>

                    <form method="POST" action="{{ route('admin.onboarding.classes') }}">
                        @csrf
                        <div id="class-rows">
                            @for ($i = 0; $i < 3; $i++)
                                <div class="row g-2 mb-2 class-row">
                                    <div class="col-6">
                                        <input type="text" name="classes[{{ $i }}][name]" class="form-control"
                                               placeholder="Class name (e.g. Class 1)" maxlength="100">
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="classes[{{ $i }}][sections]" class="form-control sections-input"
                                               placeholder="Sections (e.g. A, B)" maxlength="255">
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            @foreach (['A','B','C','D','E'] as $sec)
                                                <button type="button" class="btn btn-sm btn-light border py-0 px-2 section-chip"
                                                        data-sec="{{ $sec }}" style="font-size:.72rem;">+ {{ $sec }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endfor
                        </div>
                        <button type="button" id="add-class-row" class="btn btn-light btn-sm border mb-3">
                            <i class="bi bi-plus-lg me-1"></i>Add another class
                        </button>

                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <a href="{{ route('admin.onboarding.show', ['step' => 1]) }}" class="btn btn-link text-muted px-0">
                                <i class="bi bi-arrow-left me-1"></i>Back
                            </a>
                            <div>
                                @if ($status['classes'])
                                    <a href="{{ route('admin.onboarding.show', ['step' => 3]) }}" class="btn btn-outline-secondary me-2">
                                        Classes exist — go to fees
                                    </a>
                                @endif
                                <button type="submit" class="btn btn-primary px-4">
                                    Create classes & continue <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            {{-- ════ STEP 3 — Fee Types (optional) ═════════════════════ --}}
            @if ($step === 3)
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-1"><i class="bi bi-cash-coin me-2 text-primary"></i>Set up basic fees <span class="badge bg-secondary ms-1">optional</span></h5>
                    <p class="text-muted small mb-3">
                        Add your common fee types now (you can build full class-wise fee structures later under
                        <strong>Finance → Fee Types</strong>). Leave empty and press finish to skip.
                        <br>The <strong>frequency</strong> sets whether a fee recurs — Monthly / Quarterly / Yearly repeat each period,
                        while <strong>One-time</strong> is charged once (non-recurring), e.g. an admission fee.
                    </p>

                    <button type="button" id="fee-preset-btn" class="btn btn-outline-primary btn-sm mb-3">
                        <i class="bi bi-magic me-1"></i>Use common fee preset
                    </button>

                    <form method="POST" action="{{ route('admin.onboarding.fees') }}">
                        @csrf
                        <div id="fee-rows">
                            @foreach ([['Monthly Tuition Fee', 'monthly'], ['Admission Fee', 'one_time'], ['Exam Fee', 'quarterly']] as $i => [$placeholder, $freq])
                                <div class="row g-2 mb-2 fee-row">
                                    <div class="col-5">
                                        <input type="text" name="fees[{{ $i }}][name]" class="form-control"
                                               placeholder="{{ $placeholder }}" maxlength="100">
                                    </div>
                                    <div class="col-3">
                                        <input type="number" name="fees[{{ $i }}][amount]" class="form-control"
                                               placeholder="Amount (NPR)" min="0" step="0.01">
                                    </div>
                                    <div class="col-4">
                                        <select name="fees[{{ $i }}][frequency]" class="form-select">
                                            @foreach ($frequencies as $frequency)
                                                <option value="{{ $frequency }}" {{ $frequency === $freq ? 'selected' : '' }}>
                                                    {{ ucfirst(str_replace('_', '-', $frequency)) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" id="add-fee-row" class="btn btn-light btn-sm border mb-3">
                            <i class="bi bi-plus-lg me-1"></i>Add another fee
                        </button>

                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <a href="{{ route('admin.onboarding.show', ['step' => 2]) }}" class="btn btn-link text-muted px-0">
                                <i class="bi bi-arrow-left me-1"></i>Back
                            </a>
                            <button type="submit" class="btn btn-success px-4">
                                <i class="bi bi-check-circle me-1"></i>Finish setup
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            {{-- ── Skip ───────────────────────────────────────────────── --}}
            <form method="POST" action="{{ route('admin.onboarding.skip') }}" class="text-center mt-3"
                  onsubmit="return confirm('Skip setup? You can configure sessions, classes and fees later from the admin menus.');">
                @csrf
                <button type="submit" class="btn btn-link btn-sm text-muted">Skip setup for now</button>
            </form>

        </div>
    </div>
</main>

<script>
(function () {
    var preset = @json($classPreset);

    function addRow(containerId, html) {
        var container = document.getElementById(containerId);
        var index = container.children.length;
        var div = document.createElement('div');
        div.innerHTML = html.replaceAll('__INDEX__', index);
        container.appendChild(div.firstElementChild);
        return index;
    }

    var sectionChips =
        '<div class="d-flex flex-wrap gap-1 mt-1">' +
        ['A','B','C','D','E'].map(function (s) {
            return '<button type="button" class="btn btn-sm btn-light border py-0 px-2 section-chip" data-sec="'+s+'" style="font-size:.72rem;">+ '+s+'</button>';
        }).join('') +
        '</div>';

    var classRowHtml =
        '<div class="row g-2 mb-2 class-row">' +
        '  <div class="col-6"><input type="text" name="classes[__INDEX__][name]" class="form-control" placeholder="Class name" maxlength="100"></div>' +
        '  <div class="col-6"><input type="text" name="classes[__INDEX__][sections]" class="form-control sections-input" placeholder="Sections (e.g. A, B)" maxlength="255">' + sectionChips + '</div>' +
        '</div>';

    var feeRowHtml =
        '<div class="row g-2 mb-2 fee-row">' +
        '  <div class="col-5"><input type="text" name="fees[__INDEX__][name]" class="form-control" placeholder="Fee name" maxlength="100"></div>' +
        '  <div class="col-3"><input type="number" name="fees[__INDEX__][amount]" class="form-control" placeholder="Amount (NPR)" min="0" step="0.01"></div>' +
        '  <div class="col-4"><select name="fees[__INDEX__][frequency]" class="form-select">' +
        @json(collect($frequencies)->map(fn ($f) => '<option value="'.$f.'">'.ucfirst(str_replace('_', '-', $f)).'</option>')->implode('')) +
        '  </select></div>' +
        '</div>';

    var addClassBtn = document.getElementById('add-class-row');
    if (addClassBtn) addClassBtn.addEventListener('click', function () { addRow('class-rows', classRowHtml); });

    // Section chips — append the letter to that row's comma-separated field
    // (works for preset and dynamically-added rows via delegation).
    var classRows = document.getElementById('class-rows');
    if (classRows) classRows.addEventListener('click', function (e) {
        var chip = e.target.closest('.section-chip');
        if (!chip) return;
        var input = chip.closest('.col-6').querySelector('.sections-input');
        if (!input) return;
        var parts = input.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
        if (parts.indexOf(chip.dataset.sec) === -1) parts.push(chip.dataset.sec);
        input.value = parts.join(', ');
    });

    var addFeeBtn = document.getElementById('add-fee-row');
    if (addFeeBtn) addFeeBtn.addEventListener('click', function () { addRow('fee-rows', feeRowHtml); });

    // Auto-fill a standard set of Nepali school fee types (name + recurrence).
    var feePreset = [
        ['Monthly Tuition Fee', 'monthly'], ['Admission Fee', 'one_time'],
        ['Exam Fee', 'quarterly'], ['Library Fee', 'yearly'],
        ['Sports Fee', 'yearly'], ['Computer Fee', 'monthly'],
    ];
    var feePresetBtn = document.getElementById('fee-preset-btn');
    if (feePresetBtn) feePresetBtn.addEventListener('click', function () {
        var container = document.getElementById('fee-rows');
        container.innerHTML = '';
        feePreset.forEach(function (pair) {
            var i = addRow('fee-rows', feeRowHtml);
            var row = container.querySelectorAll('.fee-row')[i];
            row.querySelector('input[name$="[name]"]').value = pair[0];
            var sel = row.querySelector('select[name$="[frequency]"]');
            if (sel) sel.value = pair[1];
        });
    });

    var presetBtn = document.getElementById('preset-btn');
    if (presetBtn) presetBtn.addEventListener('click', function () {
        var container = document.getElementById('class-rows');
        container.innerHTML = '';
        preset.forEach(function (name) {
            var i = addRow('class-rows', classRowHtml);
            container.querySelectorAll('.class-row')[i].querySelector('input[name$="[name]"]').value = name;
            container.querySelectorAll('.class-row')[i].querySelector('input[name$="[sections]"]').value = 'A';
        });
    });
})();
</script>
@endsection
