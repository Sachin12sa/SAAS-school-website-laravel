@extends('tenant.sms.layouts.app')

@section('style')
<style>
    .asm-badge { font-size:.7rem; font-weight:700; padding:.22rem .6rem; border-radius:999px; }
    .asm-draft{background:#f1f5f9;color:#475569}.asm-calculated{background:#eff6ff;color:#1d4ed8}
    .asm-verified{background:#f5f3ff;color:#6d28d9}.asm-approved{background:#fffbeb;color:#b45309}
    .asm-published{background:#f0fdf4;color:#15803d}.asm-withheld{background:#fef2f2;color:#b91c1c}
    .asm-superseded,.asm-cancelled{background:#f1f5f9;color:#94a3b8}

    /* The lifecycle strip: where these results are, at a glance. */
    .asm-flow { display:flex; gap:.35rem; flex-wrap:wrap; }
    .asm-flow .step { font-size:.68rem; padding:.2rem .6rem; border-radius:999px; background:#f1f5f9; color:#94a3b8; font-weight:600; }
    .asm-flow .step.done { background:#dcfce7; color:#15803d; }
    .asm-flow .step.now  { background:#0d6efd; color:#fff; }
    .asm-meta { font-size:.72rem; color:#64748b; }
    .asm-null { color:#cbd5e1; }
</style>
@endsection

@section('content')
@php
    $order   = ['draft','calculated','verified','approved','published'];
    $current = $assessment->status->value;
    $atIndex = array_search($current, $order, true);
@endphp

<div class="container-fluid">

    @if (session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger py-2">{{ session('error') }}</div>   @endif

    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h5 class="mb-0 fw-bold">{{ $assessment->name }}</h5>
                <span class="asm-badge asm-{{ $current }}">{{ $assessment->status->label() }}</span>
            </div>
            <div class="asm-meta mt-1">
                {{ $assessment->type->label() }}
                @if ($assessment->term) &middot; {{ $assessment->term->name }} @endif
                @if ($assessment->published_at) &middot; published {{ $assessment->published_at->format('d M Y') }} @endif
            </div>
        </div>
        <a href="{{ route('admin.assessment.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>

    {{-- Lifecycle --}}
    <div class="card card-body py-2 mb-3">
        <div class="asm-flow">
            @foreach ($order as $i => $step)
                <span class="step {{ $i < $atIndex ? 'done' : ($i === $atIndex ? 'now' : '') }}">
                    {{ ucfirst($step) }}
                </span>
            @endforeach
            @if (in_array($current, ['withheld','superseded','cancelled'], true))
                <span class="step now">{{ ucfirst($current) }}</span>
            @endif
        </div>
        <div class="asm-meta mt-2">
            Calculated does not mean published — results stay invisible to families until the publish step.
        </div>
    </div>

    <div class="row g-3">
        {{-- Actions --}}
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header py-2 fw-semibold small">Result processing</div>
                <div class="card-body d-grid gap-2">

                    @if ($can['calculate'])
                        <form method="POST" action="{{ route('admin.assessment.calculate', $assessment->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary w-100">Calculate results</button>
                        </form>
                    @endif

                    @if ($can['verify'])
                        <form method="POST" action="{{ route('admin.assessment.verify', $assessment->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-primary w-100">Verify</button>
                        </form>
                    @endif

                    @if ($can['returnForCorrection'])
                        <form method="POST" action="{{ route('admin.assessment.return', $assessment->id) }}">
                            @csrf
                            <input type="text" name="reason" class="form-control form-control-sm mb-1"
                                   placeholder="Reason for returning…" required>
                            <button class="btn btn-sm btn-outline-warning w-100">Return for correction</button>
                        </form>
                    @endif

                    @if ($can['approve'])
                        <form method="POST" action="{{ route('admin.assessment.approve', $assessment->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-success w-100">Approve</button>
                        </form>
                    @endif

                    @if ($can['publish'])
                        <form method="POST" action="{{ route('admin.assessment.publish', $assessment->id) }}"
                              onsubmit="return confirm('Publish these results? Students and guardians will be able to see them.');">
                            @csrf
                            <button class="btn btn-sm btn-success w-100">Publish to families</button>
                        </form>
                    @endif

                    @if ($can['withhold'])
                        <form method="POST" action="{{ route('admin.assessment.withhold', $assessment->id) }}">
                            @csrf
                            <input type="text" name="reason" class="form-control form-control-sm mb-1"
                                   placeholder="Reason for withholding…" required>
                            <button class="btn btn-sm btn-outline-danger w-100">Withhold</button>
                        </form>
                    @endif

                    @if ($can['correct'])
                        <hr class="my-1">
                        <a href="{{ route('admin.assessment.preview-impact', $assessment->id) }}"
                           target="_blank" class="btn btn-sm btn-outline-secondary w-100">
                            Preview impact of a correction
                        </a>
                        <form method="POST" action="{{ route('admin.assessment.correct', $assessment->id) }}"
                              onsubmit="return confirm('Issue a correction? A new result version will supersede the published one.');">
                            @csrf
                            <input type="text" name="reason" class="form-control form-control-sm mb-1"
                                   placeholder="Reason for the correction…" required>
                            <button class="btn btn-sm btn-warning w-100">Apply correction</button>
                        </form>
                    @endif

                    @if (! collect($can)->except(['export','update','delete','enterMarks'])->contains(true))
                        <div class="text-muted small text-center py-2">
                            No actions available from this state.
                        </div>
                    @endif
                </div>
            </div>

            {{-- Marksheets + ledgers --}}
            @if ($can['export'] && $results->isNotEmpty())
                <a href="{{ route('admin.assessment.marksheet', $assessment->id) }}"
                   class="btn btn-outline-dark w-100 mb-2">Marksheets</a>
                <div class="d-flex gap-2 mb-3">
                    <a href="{{ route('admin.assessment.ledger', $assessment->id) }}"
                       class="btn btn-sm btn-outline-secondary flex-fill">Detail Ledger</a>
                    <a href="{{ route('admin.assessment.ledger.analysis', $assessment->id) }}"
                       class="btn btn-sm btn-outline-secondary flex-fill">Analysis</a>
                </div>
            @endif

            {{-- Supplementary / improvement sittings. --}}
            @if ($assessment->isPublished() || $assessment->isRetake())
                <a href="{{ route('admin.assessment.retake', $assessment->id) }}"
                   class="btn btn-outline-warning w-100 mb-3">
                    {{ $assessment->isRetake() ? 'Retake details' : 'Supplementary / improvement' }}
                </a>
            @endif

            {{-- A combined assessment has no marks of its own — it configures sources. --}}
            @if ($assessment->type->usesSourceAssessments())
                <a href="{{ route('admin.assessment.sources', $assessment->id) }}"
                   class="btn btn-outline-primary w-100 mb-3">Configure sources</a>
            @endif

            {{-- Enter marks + schedule --}}
            @if ($assessment->subjects->isNotEmpty() && $can['enterMarks'])
                <a href="{{ route('admin.assessment.entry', $assessment->id) }}"
                   class="btn btn-outline-primary w-100 mb-2">Enter marks</a>
            @endif
            @if ($assessment->subjects->isNotEmpty())
                <a href="{{ route('admin.assessment.schedule', $assessment->id) }}"
                   class="btn btn-outline-secondary w-100 mb-3">Exam schedule</a>
            @endif

            {{-- Setup summary --}}
            <div class="card mb-3">
                <div class="card-header py-2 fw-semibold small">Setup</div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between">
                        <span class="text-muted">Subjects</span><span>{{ $assessment->subjects->count() }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span class="text-muted">Classes</span><span>{{ $assessment->scopes->count() }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span class="text-muted">Pass rule</span>
                        <span>{{ $assessment->pass_rule_id ? 'Configured' : 'None (marks only)' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span class="text-muted">GPA</span>
                        <span>{{ $assessment->gpa_rule_id ? 'On' : 'Off' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span class="text-muted">Ranking</span>
                        <span>{{ $assessment->ranking_rule_id ? 'On' : 'Off' }}</span>
                    </li>
                </ul>
            </div>

            {{-- Subjects: the mark scheme lives here, per subject, so a
                 100-mark Maths and a 50-mark Health paper can coexist. --}}
            <div class="card mb-3">
                <div class="card-header py-2 fw-semibold small d-flex justify-content-between">
                    <span>Subjects</span>
                    <span class="text-muted">{{ $assessment->subjects->count() }}</span>
                </div>
                <ul class="list-group list-group-flush small">
                    @forelse ($assessment->subjects as $subject)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold">{{ $subject->subject->name ?? ('Subject #'.$subject->subject_id) }}</div>
                                    <div class="asm-meta">
                                        max {{ rtrim(rtrim(number_format($subject->effectiveFullMarks(), 2), '0'), '.') }}
                                        @if ($subject->pass_marks !== null)
                                            &middot; pass {{ rtrim(rtrim(number_format((float) $subject->pass_marks, 2), '0'), '.') }}
                                        @else
                                            &middot; <span class="asm-null">no pass mark</span>
                                        @endif
                                        @foreach ($subject->components as $component)
                                            <br><span class="text-muted">{{ $component->name }}: {{ rtrim(rtrim(number_format((float) $component->full_marks, 2), '0'), '.') }}</span>
                                        @endforeach
                                    </div>
                                </div>
                                @if ($can['update'])
                                    <form method="POST" action="{{ route('admin.assessment.subjects.destroy', [$assessment->id, $subject->id]) }}"
                                          onsubmit="return confirm('Remove this subject and its marks?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger p-0">remove</button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">No subjects yet — add one below.</li>
                    @endforelse
                </ul>

                @if ($can['update'])
                    <div class="card-body border-top">
                        <form method="POST" action="{{ route('admin.assessment.subjects.store', $assessment->id) }}">
                            @csrf
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label small mb-1">Subject</label>
                                    <select name="subject_id" class="form-select form-select-sm" required>
                                        <option value="">— choose —</option>
                                        @foreach (\App\Models\Subject::orderBy('name')->get() as $s)
                                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Full marks</label>
                                    <input type="number" step="0.01" name="full_marks" value="100" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Pass marks</label>
                                    <input type="number" step="0.01" name="pass_marks" class="form-control form-control-sm" placeholder="optional">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Theory max</label>
                                    <input type="number" step="0.01" name="theory_full" class="form-control form-control-sm" placeholder="optional">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1">Practical max</label>
                                    <input type="number" step="0.01" name="practical_full" class="form-control form-control-sm" placeholder="optional">
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-outline-primary w-100">Add subject</button>
                                </div>
                            </div>
                        </form>
                    </div>
                @endif
            </div>

            @if ($versions->isNotEmpty())
                <div class="card">
                    <div class="card-header py-2 fw-semibold small">Result versions</div>
                    <ul class="list-group list-group-flush small">
                        @foreach ($versions as $v)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Version {{ $v->version }}</span>
                                    <span class="{{ $v->isCurrent() ? 'text-success' : 'text-muted' }}">
                                        {{ ucfirst($v->status) }}
                                    </span>
                                </div>
                                <div class="asm-meta">
                                    {{ $v->student_count }} students
                                    @if ($v->published_at) &middot; {{ $v->published_at->format('d M Y H:i') }} @endif
                                </div>
                                @if ($v->reason)
                                    <div class="asm-meta fst-italic">“{{ $v->reason }}”</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Results --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small">Results</span>
                    <span class="asm-meta">{{ $results->count() }} student(s)</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Student</th>
                                <th class="text-end">Marks</th>
                                <th class="text-end">%</th>
                                <th>Grade</th>
                                <th class="text-end">GPA</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($results as $r)
                            <tr>
                                <td class="text-muted">{{ $r->rank ?? '—' }}</td>
                                <td>
                                    {{ trim(($r->student->name ?? 'Student').' '.($r->student->last_name ?? '')) }}
                                    <div class="asm-meta">{{ $r->student->admission_number ?? '' }}</div>
                                </td>
                                <td class="text-end">{{ rtrim(rtrim(number_format((float) $r->total_obtained, 2), '0'), '.') }}
                                    <span class="text-muted">/ {{ rtrim(rtrim(number_format((float) $r->total_full_marks, 2), '0'), '.') }}</span>
                                </td>
                                <td class="text-end">
                                    @if ($r->percentage !== null) {{ $r->percentage }}% @else <span class="asm-null">—</span> @endif
                                </td>
                                <td>{{ $r->grade ?? '—' }}</td>
                                <td class="text-end">
                                    {{-- null GPA means "switched off", not zero --}}
                                    @if ($r->gpa !== null) {{ $r->gpa }} @else <span class="asm-null">—</span> @endif
                                </td>
                                <td>
                                    @if ($r->is_pass === null)
                                        <span class="asm-null small">no pass/fail</span>
                                    @elseif ($r->is_pass)
                                        <span class="text-success small fw-semibold">Pass</span>
                                    @else
                                        <span class="text-danger small fw-semibold">
                                            Fail
                                            @if ($r->subjects_failed) ({{ $r->subjects_failed }}) @endif
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No results yet. Enter marks, then press <strong>Calculate results</strong>.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
