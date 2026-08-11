@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .su-card .card-header { font-size:.78rem; font-weight:700; }
    .su-row { font-size:.83rem; }
    .su-meta { font-size:.7rem; color:#94a3b8; }
    .su-badge { font-size:.62rem; font-weight:700; padding:.1rem .45rem; border-radius:999px; }
    .su-default { background:#eff6ff; color:#1d4ed8; }
    .su-inuse   { background:#f0fdf4; color:#15803d; }
    .su-form { background:#f8fafc; border-top:1px solid #e2e8f0; }
    .su-form .form-label { font-size:.7rem; margin-bottom:.15rem; color:#475569; }
    details.su-add summary { cursor:pointer; font-size:.78rem; font-weight:600; color:#0d6efd; }
</style>
@endsection

@section('content')
<div class="container-fluid">

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h5 class="mb-0 fw-bold">Assessment Setup</h5>
            <small class="text-muted">
                School-wide result policy — configured once, reused by every assessment.
                A rule in use by an assessment cannot be deleted.
            </small>
        </div>
        <a href="{{ route('admin.assessment.dashboard') }}" class="btn btn-sm btn-outline-secondary">Dashboard</a>
    </div>

    {{-- Templates over blank pages: one click configures a coherent set of
         rules, all editable afterwards. --}}
    <div class="card su-card mb-3">
        <div class="card-header py-2">Quick setup <span class="su-meta fw-normal">— apply a preset, then adjust anything</span></div>
        <div class="card-body">
            <div class="row g-2">
                @foreach ($presets as $key => $preset)
                    <div class="col-md-6 col-xl-4">
                        <div class="border rounded p-2 h-100 d-flex flex-column">
                            <div class="fw-semibold" style="font-size:.84rem">{{ $preset['label'] }}</div>
                            <div class="su-meta flex-grow-1 my-1">{{ $preset['description'] }}</div>
                            <ul class="su-meta mb-2 ps-3">
                                @foreach ($preset['creates'] as $line)
                                    <li>{{ $line }}</li>
                                @endforeach
                            </ul>
                            <form method="POST" action="{{ route('admin.assessment.setup.preset') }}">
                                @csrf
                                <input type="hidden" name="preset" value="{{ $key }}">
                                <button class="btn btn-sm btn-outline-primary w-100">Apply</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="su-meta mt-2">
                Presets only add what is missing — applying one twice, or applying two, never deletes existing rules.
            </div>
        </div>
    </div>

    <div class="row g-3">

        {{-- ── Grading systems (managed in the existing builder) ─────────── --}}
        <div class="col-lg-6">
            <div class="card su-card">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <span>Grading systems</span>
                    <a href="{{ url('admin/examination/grading-system') }}" class="btn btn-sm btn-outline-primary py-0">Open builder</a>
                </div>
                <ul class="list-group list-group-flush">
                    @forelse ($gradeScales as $scale)
                        <li class="list-group-item su-row d-flex justify-content-between align-items-center">
                            <div>
                                {{ $scale->name }}
                                <span class="su-meta">v{{ $scale->version }} &middot; {{ ucfirst($scale->status) }}</span>
                                @if ($scale->isLocked())
                                    <span class="su-meta">&middot; locked (has graded results)</span>
                                @endif
                            </div>
                            @if ($scale->is_default) <span class="su-badge su-default">Default</span> @endif
                        </li>
                    @empty
                        <li class="list-group-item su-meta">No grading systems yet — the NEB fallback applies.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- ── Assessment terms ───────────────────────────────────────────── --}}
        <div class="col-lg-6">
            <div class="card su-card">
                <div class="card-header py-2">Assessment terms <span class="su-meta fw-normal">— First Terminal, Annual, …</span></div>
                <ul class="list-group list-group-flush">
                    @forelse ($terms as $term)
                        <li class="list-group-item su-row d-flex justify-content-between align-items-center">
                            <span>{{ $term->name }}</span>
                            <form method="POST" action="{{ route('admin.assessment.setup.terms.destroy', $term->id) }}"
                                  onsubmit="return confirm('Delete this term?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger p-0 su-meta">delete</button>
                            </form>
                        </li>
                    @empty
                        <li class="list-group-item su-meta">No terms yet.</li>
                    @endforelse
                </ul>
                <div class="su-form p-3">
                    <form method="POST" action="{{ route('admin.assessment.setup.terms.store') }}" class="d-flex gap-2">
                        @csrf
                        <input name="name" class="form-control form-control-sm" required placeholder="e.g. Second Terminal 2082">
                        <button class="btn btn-sm btn-primary">Add</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- ── Pass rules ─────────────────────────────────────────────────── --}}
        <div class="col-lg-6">
            <div class="card su-card">
                <div class="card-header py-2">Pass rules <span class="su-meta fw-normal">— optional; no rule = marks only</span></div>
                <ul class="list-group list-group-flush">
                    @forelse ($passRules as $rule)
                        <li class="list-group-item su-row">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    {{ $rule->name }}
                                    @if ($rule->is_default) <span class="su-badge su-default">Default</span> @endif
                                    @if (($usage['pass'][$rule->id] ?? 0) > 0)
                                        <span class="su-badge su-inuse">{{ $usage['pass'][$rule->id] }} in use</span>
                                    @endif
                                    <div class="su-meta">
                                        {{ strtoupper($rule->logic) }} of:
                                        {{ $rule->conditions->map->describe()->implode(' · ') ?: 'no conditions' }}
                                    </div>
                                </div>
                                <div class="d-flex gap-1">
                                    @unless ($rule->is_default)
                                        <form method="POST" action="{{ route('admin.assessment.setup.default', ['pass', $rule->id]) }}">
                                            @csrf <button class="btn btn-sm btn-link p-0 su-meta">default</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('admin.assessment.setup.destroy', ['pass', $rule->id]) }}"
                                          onsubmit="return confirm('Delete this pass rule?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger p-0 su-meta">delete</button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item su-meta">None — assessments record marks with no pass/fail.</li>
                    @endforelse
                </ul>
                <div class="su-form p-3">
                    <details class="su-add">
                        <summary>Add a pass rule</summary>
                        <form method="POST" action="{{ route('admin.assessment.setup.store', 'pass') }}" class="mt-2">
                            @csrf
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label">Name</label>
                                    <input name="name" class="form-control form-control-sm" required placeholder="e.g. Theory + Practical">
                                </div>
                                <div class="col-3">
                                    <label class="form-label">Logic</label>
                                    <select name="logic" class="form-select form-select-sm">
                                        <option value="all">ALL must pass</option>
                                        <option value="any">ANY one passes</option>
                                    </select>
                                </div>
                                <div class="col-3">
                                    <label class="form-label">NG means</label>
                                    <select name="ng_treatment" class="form-select form-select-sm">
                                        <option value="ignore">Ignore</option>
                                        <option value="fail">Fail</option>
                                        <option value="incomplete">Incomplete</option>
                                    </select>
                                </div>
                                @for ($i = 0; $i < 3; $i++)
                                    <div class="col-4">
                                        <select name="conditions[{{ $i }}][target]" class="form-select form-select-sm">
                                            <option value="">— condition {{ $i + 1 }} —</option>
                                            @foreach (\App\Models\Assessment\PassCondition::TARGETS as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-4">
                                        <input type="number" step="0.01" min="0" name="conditions[{{ $i }}][value]"
                                               class="form-control form-control-sm" placeholder="threshold">
                                    </div>
                                    <div class="col-4">
                                        <select name="conditions[{{ $i }}][value_type]" class="form-select form-select-sm">
                                            <option value="marks">marks</option>
                                            <option value="percent">%</option>
                                        </select>
                                    </div>
                                @endfor
                                <div class="col-12">
                                    <button class="btn btn-sm btn-primary">Create pass rule</button>
                                </div>
                            </div>
                        </form>
                    </details>
                </div>
            </div>
        </div>

        {{-- ── Ranking rules ──────────────────────────────────────────────── --}}
        <div class="col-lg-6">
            <div class="card su-card">
                <div class="card-header py-2">Ranking rules <span class="su-meta fw-normal">— optional; no rule = nobody ranked</span></div>
                <ul class="list-group list-group-flush">
                    @forelse ($rankingRules as $rule)
                        <li class="list-group-item su-row d-flex justify-content-between align-items-start">
                            <div>
                                {{ $rule->name }}
                                @if ($rule->is_default) <span class="su-badge su-default">Default</span> @endif
                                @if (($usage['ranking'][$rule->id] ?? 0) > 0)
                                    <span class="su-badge su-inuse">{{ $usage['ranking'][$rule->id] }} in use</span>
                                @endif
                                <div class="su-meta">
                                    {{ $rule->populationLabel() }} &middot; by {{ $rule->metric }} &middot;
                                    ties {{ $rule->tie_policy }} &middot;
                                    {{ $rule->include_failed ? 'failed ranked' : 'failed excluded' }}
                                </div>
                            </div>
                            <div class="d-flex gap-1">
                                @unless ($rule->is_default)
                                    <form method="POST" action="{{ route('admin.assessment.setup.default', ['ranking', $rule->id]) }}">
                                        @csrf <button class="btn btn-sm btn-link p-0 su-meta">default</button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('admin.assessment.setup.destroy', ['ranking', $rule->id]) }}"
                                      onsubmit="return confirm('Delete this ranking rule?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0 su-meta">delete</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item su-meta">None — results carry no rank.</li>
                    @endforelse
                </ul>
                <div class="su-form p-3">
                    <details class="su-add">
                        <summary>Add a ranking rule</summary>
                        <form method="POST" action="{{ route('admin.assessment.setup.store', 'ranking') }}" class="mt-2">
                            @csrf
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label">Name</label>
                                    <input name="name" class="form-control form-control-sm" required placeholder="e.g. Class rank">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Population</label>
                                    <select name="population" class="form-select form-select-sm">
                                        @foreach (\App\Models\Assessment\RankingRule::POPULATIONS as $value => $label)
                                            <option value="{{ $value }}" @selected($value === 'class')>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Metric</label>
                                    <select name="metric" class="form-select form-select-sm">
                                        @foreach (\App\Models\Assessment\RankingRule::METRICS as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Ties</label>
                                    <select name="tie_policy" class="form-select form-select-sm">
                                        @foreach (\App\Models\Assessment\RankingRule::TIE_POLICIES as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4 d-flex align-items-end">
                                    <div class="form-check">
                                        <input type="hidden" name="include_failed" value="0">
                                        <input class="form-check-input" type="checkbox" name="include_failed" value="1" checked id="incFailed">
                                        <label class="form-check-label small" for="incFailed">Rank failed students</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-primary">Create ranking rule</button>
                                </div>
                            </div>
                        </form>
                    </details>
                </div>
            </div>
        </div>

        {{-- ── GPA rules ──────────────────────────────────────────────────── --}}
        <div class="col-lg-6">
            <div class="card su-card">
                <div class="card-header py-2">GPA rules <span class="su-meta fw-normal">— optional; no rule = no GPA</span></div>
                <ul class="list-group list-group-flush">
                    @forelse ($gpaRules as $rule)
                        <li class="list-group-item su-row d-flex justify-content-between align-items-start">
                            <div>
                                {{ $rule->name }}
                                @if ($rule->is_default) <span class="su-badge su-default">Default</span> @endif
                                @if (($usage['gpa'][$rule->id] ?? 0) > 0)
                                    <span class="su-badge su-inuse">{{ $usage['gpa'][$rule->id] }} in use</span>
                                @endif
                                <div class="su-meta">{{ $rule->methodologyLabel() }} &middot; {{ $rule->decimals }} decimals</div>
                            </div>
                            <div class="d-flex gap-1">
                                @unless ($rule->is_default)
                                    <form method="POST" action="{{ route('admin.assessment.setup.default', ['gpa', $rule->id]) }}">
                                        @csrf <button class="btn btn-sm btn-link p-0 su-meta">default</button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('admin.assessment.setup.destroy', ['gpa', $rule->id]) }}"
                                      onsubmit="return confirm('Delete this GPA rule?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0 su-meta">delete</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item su-meta">None — results carry no GPA.</li>
                    @endforelse
                </ul>
                <div class="su-form p-3">
                    <details class="su-add">
                        <summary>Add a GPA rule</summary>
                        <form method="POST" action="{{ route('admin.assessment.setup.store', 'gpa') }}" class="mt-2">
                            @csrf
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label">Name</label>
                                    <input name="name" class="form-control form-control-sm" required placeholder="e.g. NEB GPA">
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Methodology</label>
                                    <select name="methodology" class="form-select form-select-sm">
                                        @foreach (\App\Models\Assessment\GpaRule::METHODOLOGIES as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-primary">Create GPA rule</button>
                                </div>
                            </div>
                        </form>
                    </details>
                </div>
            </div>
        </div>

        {{-- ── Remark rules + calculation profiles ────────────────────────── --}}
        <div class="col-lg-6">
            <div class="card su-card mb-3">
                <div class="card-header py-2">Remark rules</div>
                <ul class="list-group list-group-flush">
                    @forelse ($remarkRules as $rule)
                        <li class="list-group-item su-row d-flex justify-content-between align-items-start">
                            <div>
                                {{ $rule->name }}
                                @if (($usage['remark'][$rule->id] ?? 0) > 0)
                                    <span class="su-badge su-inuse">{{ $usage['remark'][$rule->id] }} in use</span>
                                @endif
                                <div class="su-meta">{{ $rule->modeLabel() }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.assessment.setup.destroy', ['remark', $rule->id]) }}"
                                  onsubmit="return confirm('Delete this remark rule?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger p-0 su-meta">delete</button>
                            </form>
                        </li>
                    @empty
                        <li class="list-group-item su-meta">None — reports carry no remark line.</li>
                    @endforelse
                </ul>
                <div class="su-form p-3">
                    <details class="su-add">
                        <summary>Add a remark rule</summary>
                        <form method="POST" action="{{ route('admin.assessment.setup.store', 'remark') }}" class="mt-2">
                            @csrf
                            <div class="row g-2">
                                <div class="col-4">
                                    <label class="form-label">Name</label>
                                    <input name="name" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Mode</label>
                                    <select name="mode" class="form-select form-select-sm">
                                        @foreach (\App\Models\Assessment\RemarkRule::MODES as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Automatic source</label>
                                    <select name="source" class="form-select form-select-sm">
                                        @foreach (\App\Models\Assessment\RemarkRule::SOURCES as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-primary">Create remark rule</button>
                                </div>
                            </div>
                        </form>
                    </details>
                </div>
            </div>

            <div class="card su-card">
                <div class="card-header py-2">Calculation profiles</div>
                <ul class="list-group list-group-flush">
                    @forelse ($profiles as $profile)
                        <li class="list-group-item su-row d-flex justify-content-between align-items-start">
                            <div>
                                {{ $profile->name }}
                                @if (($usage['profile'][$profile->id] ?? 0) > 0)
                                    <span class="su-badge su-inuse">{{ $usage['profile'][$profile->id] }} in use</span>
                                @endif
                                <div class="su-meta">{{ $profile->methodLabel() }} &middot; rounding {{ $profile->rounding }} ({{ $profile->decimals }} dp)</div>
                            </div>
                            <form method="POST" action="{{ route('admin.assessment.setup.destroy', ['profile', $profile->id]) }}"
                                  onsubmit="return confirm('Delete this profile?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger p-0 su-meta">delete</button>
                            </form>
                        </li>
                    @empty
                        <li class="list-group-item su-meta">None — assessments use the simple method.</li>
                    @endforelse
                </ul>
                <div class="su-form p-3">
                    <details class="su-add">
                        <summary>Add a calculation profile</summary>
                        <form method="POST" action="{{ route('admin.assessment.setup.store', 'profile') }}" class="mt-2">
                            @csrf
                            <div class="row g-2">
                                <div class="col-4">
                                    <label class="form-label">Name</label>
                                    <input name="name" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Method</label>
                                    <select name="method" class="form-select form-select-sm">
                                        @foreach (\App\Models\Assessment\CalculationProfile::METHODS as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Rounding</label>
                                    <select name="rounding" class="form-select form-select-sm">
                                        @foreach (\App\Models\Assessment\CalculationProfile::ROUNDING as $value)
                                            <option value="{{ $value }}">{{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-primary">Create profile</button>
                                </div>
                            </div>
                        </form>
                    </details>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
