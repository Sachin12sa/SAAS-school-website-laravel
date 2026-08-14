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
                @if ($assessment->published_at) &middot; published {{ bs_date($assessment->published_at, 'd M Y') }} @endif
            </div>
        </div>
        <a href="{{ route('admin.assessment.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
    </div>

    @if ($assessment->entryIsLocked())
        <div class="alert alert-secondary py-2 px-3" style="font-size:.83rem">
            <i class="bi bi-lock-fill me-1"></i>
            <strong>Mark entry is closed.</strong>
            Marks were declared final @if ($assessment->entry_locked_at) on {{ bs_date($assessment->entry_locked_at, 'd M Y') }}@endif.
            Reopen it above to change one.
        </div>
    @endif

    @if ($assessment->description)
        <div class="alert alert-light border py-2 px-3" style="font-size:.83rem">{{ $assessment->description }}</div>
    @endif

    {{-- Setup checklist — what THIS type still needs, and why.
         Rendered from ReadinessService, the same source the Calculate guard
         refuses on, so the page and the rule can never disagree. --}}
    @php $hardBlockers = collect($readiness['blockers'])->where('hard', true); @endphp
    @unless ($readiness['ready'])
        <div class="card border-warning mb-3">
            <div class="card-header py-2 bg-warning-subtle fw-semibold small">
                {{ $hardBlockers->isEmpty() ? 'Worth checking' : 'Not ready yet' }} —
                {{ count($readiness['blockers']) }} thing(s) to look at
            </div>
            <ul class="list-group list-group-flush">
                @foreach ($readiness['blockers'] as $blocker)
                    <li class="list-group-item py-2">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <span class="fw-semibold small">{{ $blocker['label'] }}</span>
                                <div class="asm-meta">{{ $blocker['detail'] }}</div>
                            </div>
                            @if ($blocker['route'])
                                <a href="{{ route($blocker['route'], $assessment->id) }}"
                                   class="btn btn-sm btn-outline-primary py-0 flex-shrink-0">Fix</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endunless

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

                    @if ($can['calculate'] && $hardBlockers->isNotEmpty())
                        <div class="alert alert-light border py-2 px-2 mb-2 small">
                            Finish the setup above before calculating — calculating now would
                            produce an empty result.
                        </div>
                    @endif
                    @if ($can['calculate'] && $hardBlockers->isEmpty())
                        <form method="POST" action="{{ route('admin.assessment.calculate', $assessment->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary w-100">Calculate results</button>
                        </form>
                    @endif

                    {{-- Entry lock — V1's control on the marks register.
                         Independent of the result lifecycle: "all marks are in,
                         nobody touch anything" is a real instruction a school
                         gives before anything is calculated. --}}
                    @if ($can['lockEntry'] && ! $assessment->entryIsLocked())
                        <form method="POST" action="{{ route('admin.assessment.lock-entry', $assessment->id) }}"
                              onsubmit="return confirm('Close mark entry? Teachers will no longer be able to change marks.');">
                            @csrf
                            <button class="btn btn-sm btn-outline-secondary w-100">
                                <i class="bi bi-lock-fill me-1"></i>Close mark entry
                            </button>
                        </form>
                    @endif
                    @if ($can['lockEntry'] && $assessment->entryIsLocked())
                        <form method="POST" action="{{ route('admin.assessment.unlock-entry', $assessment->id) }}">
                            @csrf
                            <input type="text" name="reason" class="form-control form-control-sm mb-1"
                                   placeholder="Reason for reopening…" required>
                            <button class="btn btn-sm btn-outline-warning w-100">
                                <i class="bi bi-unlock-fill me-1"></i>Reopen mark entry
                            </button>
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

                    @if ($can['cancel'])
                        <hr class="my-1">
                        {{-- Cancel is not Delete. A cancelled exam stays on the
                             record with its reason and audit trail; a deleted
                             draft never existed. Schools need both. --}}
                        <form method="POST" action="{{ route('admin.assessment.cancel', $assessment->id) }}"
                              onsubmit="return confirm('Cancel this assessment? It stays on the record, marked cancelled, and can no longer be marked or published.');">
                            @csrf
                            <input type="text" name="reason" class="form-control form-control-sm mb-1"
                                   placeholder="Reason for cancelling…" required>
                            <button class="btn btn-sm btn-outline-dark w-100">Cancel assessment</button>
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
                {{-- The branded document, from the school's own design. --}}
                <a href="{{ route('admin.assessment.report-card', $assessment->id) }}"
                   target="_blank" class="btn btn-dark w-100 mb-2">Report cards</a>
                {{-- Admit cards need the routine, not the results, so this is
                     offered as soon as sittings exist rather than after
                     publication. --}}
                @if ($assessment->sessions()->exists())
                    <a href="{{ route('admin.assessment.admit-card', $assessment->id) }}"
                       target="_blank" class="btn btn-outline-dark w-100 mb-2">Admit cards</a>
                @endif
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

            {{-- Classes — who is being assessed.
                 This was settable only on the create form, so an assessment
                 created without a class had no students, could never produce a
                 result, and could not be repaired short of starting again. --}}
            <div class="card mb-3">
                <div class="card-header py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small">Classes</span>
                    <span class="asm-meta">{{ $assessment->enrolledStudents()->count() }} student(s)</span>
                </div>
                <ul class="list-group list-group-flush small">
                    @forelse ($assessment->scopes as $scope)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                {{ $scope->label() }}
                                @if ($scope->section_id)
                                    <span class="asm-meta">&middot; section {{ optional($sectionOptions->firstWhere('id', $scope->section_id))->name ?? $scope->section_id }}</span>
                                @else
                                    <span class="asm-meta">&middot; whole class</span>
                                @endif
                            </span>
                            @if ($can['update'])
                                <form method="POST" action="{{ route('admin.assessment.scopes.destroy', [$assessment->id, $scope->id]) }}"
                                      onsubmit="return confirm('Remove this class from the assessment?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0">remove</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item text-muted">
                            No classes yet — add one, or this assessment has nobody to assess.
                        </li>
                    @endforelse
                </ul>

                @if ($can['update'])
                    <div class="card-body border-top">
                        {{-- A school class and a higher-education level answer
                             the same two questions — who sits this exam, and
                             which papers exist — so they are one control with
                             two shapes, not two features. The level tab only
                             appears where the school actually runs programmes. --}}
                        @if ($levelOptions->isNotEmpty())
                            <ul class="nav nav-pills nav-fill mb-2" style="font-size:.78rem;">
                                <li class="nav-item">
                                    <a class="nav-link active py-1" href="#asm-scope-class" data-bs-toggle="tab">School class</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-1" href="#asm-scope-he" data-bs-toggle="tab">Programme level</a>
                                </li>
                            </ul>
                        @endif

                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="asm-scope-class">
                                <form method="POST" action="{{ route('admin.assessment.scopes.store', $assessment->id) }}"
                                      class="row g-2">
                                    @csrf
                                    <div class="col-6">
                                        <label class="form-label small mb-1">Class</label>
                                        <select name="class_id" id="asm-class" class="form-select form-select-sm" required>
                                            <option value="">— choose —</option>
                                            @foreach ($classOptions as $class)
                                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small mb-1">Section</label>
                                        <select name="section_id" id="asm-section" class="form-select form-select-sm">
                                            <option value="">Whole class</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-sm btn-outline-primary w-100">Add class</button>
                                    </div>
                                </form>
                            </div>

                            @if ($levelOptions->isNotEmpty())
                                <div class="tab-pane fade" id="asm-scope-he">
                                    <form method="POST" action="{{ route('admin.assessment.scopes.store', $assessment->id) }}"
                                          class="row g-2">
                                        @csrf
                                        <div class="col-12">
                                            <label class="form-label small mb-1">Programme level</label>
                                            <select name="program_level_id" class="form-select form-select-sm" required>
                                                <option value="">— choose —</option>
                                                @foreach ($levelOptions as $level)
                                                    <option value="{{ $level->id }}">
                                                        {{ $level->program->name ?? 'Programme' }} — {{ $level->label }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small mb-1">
                                                Batch <span class="text-muted" style="font-size:.7rem;">(optional)</span>
                                            </label>
                                            <select name="batch_id" class="form-select form-select-sm">
                                                <option value="">Every batch on this level</option>
                                                @foreach ($batchOptions as $batch)
                                                    <option value="{{ $batch->id }}">{{ $batch->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <button class="btn btn-sm btn-outline-primary w-100">Add level</button>
                                        </div>
                                    </form>
                                    <div class="asm-meta mt-2">
                                        Students come from who is enrolled on the level. Papers come from the
                                        subjects assigned to it under Academics → Subjects.
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- Subjects, grouped by the class that studies them.

                 They are NOT typed here. The school already recorded which
                 subjects each class takes, and what each is marked out of, in
                 Academics → Class Subjects; this screen reads that. The form
                 that used to sit at the bottom asked for all of it a second
                 time, which is both eighty rows of work for a ten-class exam
                 and the commonest way a paper ends up marked out of the wrong
                 total. --}}
            <div class="card mb-3">
                <div class="card-header py-2 fw-semibold small d-flex justify-content-between">
                    <span>Subjects</span>
                    <span class="text-muted">{{ $assessment->subjects->count() }}</span>
                </div>

                @php
                    // Class 10 sits Accountancy and Class 11 sits Physics — one
                    // flat list would read as if every class sat everything.
                    // Grouped by whichever scope owns each paper. A school
                    // class and a programme level are the same idea here: the
                    // group whose students sit it.
                    $byClass = $assessment->subjects->groupBy(
                        fn ($s) => $s->program_level_id ? 'L'.$s->program_level_id : ($s->class_id ?: '')
                    );
                    $groupNames = $assessment->scopes->mapWithKeys(fn ($sc) => [
                        ($sc->program_level_id ? 'L'.$sc->program_level_id : ($sc->class_id ?: '')) => $sc->label(),
                    ]);
                @endphp

                <ul class="list-group list-group-flush small">
                    @forelse ($byClass as $classId => $group)
                        <li class="list-group-item bg-light py-1">
                            <span class="fw-semibold text-primary" style="font-size:.75rem;">
                                <i class="bi bi-building me-1"></i>
                                {{ $classId === '' ? 'Every class on this exam' : ($groupNames[$classId] ?? 'Group '.$classId) }}
                            </span>
                            <span class="asm-meta">&middot; {{ $group->count() }} paper(s)</span>
                        </li>

                        @foreach ($group as $subject)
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
                        @endforeach
                    @empty
                        <li class="list-group-item">
                            <div class="text-muted">No subjects on this exam.</div>
                            {{-- Say why, because the reason is always the same
                                 one and it is not on this screen. --}}
                            <div class="asm-meta mt-1">
                                They are taken from what each class studies. If this is empty, the
                                classes on this exam have no <strong>active</strong> subject
                                assignments yet.
                            </div>
                        </li>
                    @endforelse
                </ul>

                @if ($can['update'])
                    <div class="card-body border-top bg-light py-2">
                        @if ($availableFromClass->isNotEmpty())
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <div>
                                    <span class="small fw-semibold">{{ $availableFromClass->count() }} subject(s) on these classes are not here yet</span>
                                    <div class="asm-meta">
                                        {{ $availableFromClass->take(5)->pluck('subject_name')->implode(', ') }}@if ($availableFromClass->count() > 5) …@endif
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('admin.assessment.subjects.sync', $assessment->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary py-0 flex-shrink-0">Add them</button>
                                </form>
                            </div>
                        @endif

                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <a href="{{ route('admin.assign-subjects.index') }}" class="btn btn-sm btn-outline-secondary py-0">
                                <i class="bi bi-pencil me-1"></i>Edit class subjects
                            </a>
                            {{-- For an exam built before subjects were keyed by
                                 class, or one whose class lists were corrected
                                 afterwards. Anything with marks entered is kept. --}}
                            <form method="POST" action="{{ route('admin.assessment.subjects.rebuild', $assessment->id) }}"
                                  onsubmit="return confirm('Take the subject list from the classes again? Subjects that already have marks are kept.');">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary py-0">
                                    <i class="bi bi-arrow-repeat me-1"></i>Rebuild from classes
                                </button>
                            </form>
                        </div>
                        <div class="asm-meta mt-2">
                            Subjects and their marks come from Academics → Class Subjects.
                            Change them there and rebuild, so the exam and the timetable never disagree.
                        </div>
                    </div>
                @endif
            </div>

            @if ($lastRun)
                <div class="card mb-3">
                    <div class="card-header py-2 fw-semibold small">Last calculation</div>
                    <div class="card-body py-2 small">
                        <div>
                            @if ($lastRun->status === 'completed')
                                <span class="text-success"><i class="bi bi-check2-circle me-1"></i>Completed</span>
                            @elseif ($lastRun->status === 'failed')
                                <span class="text-danger"><i class="bi bi-x-circle me-1"></i>Failed</span>
                            @else
                                <span class="text-warning"><i class="bi bi-hourglass-split me-1"></i>Running</span>
                            @endif
                            @if ($lastRun->humanDuration())
                                <span class="asm-meta">in {{ $lastRun->humanDuration() }}</span>
                            @endif
                        </div>
                        <div class="asm-meta">
                            {{ $lastRun->students }} student(s) &middot; {{ $lastRun->subjects }} subject(s)
                            @if ($lastRun->trigger !== 'calculate') &middot; after a {{ $lastRun->trigger }} @endif
                            <br>{{ bs_datetime($lastRun->started_at) }}
                            @if ($lastRun->actor)
                                &middot; {{ trim($lastRun->actor->name.' '.($lastRun->actor->last_name ?? '')) }}
                            @endif
                        </div>
                        @if ($lastRun->error)
                            <div class="text-danger mt-1" style="font-size:.78rem;">{{ $lastRun->error }}</div>
                        @endif
                    </div>
                </div>
            @endif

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
                                    @if ($v->published_at) &middot; {{ bs_datetime($v->published_at) }} @endif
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

@section('script')
<script>
// Sections belong to a class, so the Add-class form only offers that class's
// sections. The mark-scheme autofill that used to live here went with the
// hand-typed subject form: marks come from the class's subject list now, and
// prefilling a field nobody should be typing was solving the wrong problem.
(function () {
    var classSel   = document.getElementById('asm-class');
    var sectionSel = document.getElementById('asm-section');
    var sections   = @json($sectionOptions ?? []);

    if (!classSel || !sectionSel) { return; }

    classSel.addEventListener('change', function () {
        var chosen = this.value;
        sectionSel.innerHTML = '<option value="">Whole class</option>';
        sections.filter(function (s) { return String(s.class_id) === String(chosen); })
            .forEach(function (s) {
                var opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.name;
                sectionSel.appendChild(opt);
            });
    });
})();
</script>
@endsection
