{{--
    One student's published results — shared by the student portal and the
    guardian portal, because a guardian and a child looking at the same exam
    must see the same thing.

    Every value here is read as published. Nothing is recomputed in the view:
    a portal that recalculated a grade could contradict the marksheet the family
    is holding.

    The rule that shapes this file: **optional means null, never zero.**
      is_pass === true   → PASS
      is_pass === false  → FAIL
      is_pass === null   → this school records marks without a pass concept.
                           Showing FAIL here would tell a parent their child
                           failed an exam that has no failing.
--}}
@props(['records'])

@forelse ($records as $value)
    @php
        $isPass    = $value['is_pass'] ?? null;      // may legitimately be null
        $pct       = $value['percentage'] === null ? null : (float) $value['percentage'];
        $pctColor  = $pct === null ? 'secondary'
                    : ($pct >= 80 ? 'success' : ($pct >= 60 ? 'primary' : ($pct >= 40 ? 'warning' : 'danger')));
        // The V1 history carries four extra per-subject columns; V2 subjects
        // are component-based and have none. Show them only where they exist.
        $showLegacyColumns = ($value['source'] ?? 'v1') === 'v1';
    @endphp

    <div class="card border-0 shadow-sm mb-5 {{ $value['superseded'] ?? false ? 'opacity-75' : '' }}">

        <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2"
            style="background:linear-gradient(135deg,#1a73e8 0%,#0d47a1 100%);border-radius:.75rem .75rem 0 0;">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-mortarboard-fill text-white" style="font-size:1.4rem;opacity:.8;"></i>
                <div>
                    <h6 class="mb-0 fw-bold text-white">{{ $value['name'] }}</h6>
                    <div class="text-white-50" style="font-size:.72rem;">
                        @if (!empty($value['published_at']))
                            Published {{ bs_date($value['published_at'], 'd M Y') }}
                        @endif
                        @if (!empty($value['is_retake']))
                            &middot; {{ ucfirst($value['retake_kind'] ?? 'retake') }} sitting
                        @endif
                    </div>
                </div>
            </div>

            @if ($isPass === true)
                <span class="badge bg-success fs-6 px-3 py-2 fw-bold">
                    <i class="bi bi-check-circle-fill me-1"></i>OVERALL PASS
                </span>
            @elseif ($isPass === false)
                <span class="badge bg-danger fs-6 px-3 py-2 fw-bold">
                    <i class="bi bi-x-circle-fill me-1"></i>OVERALL FAIL
                </span>
            @else
                {{-- No pass rule on this assessment. Say so; do not invent one. --}}
                <span class="badge bg-light text-dark fs-6 px-3 py-2 fw-semibold">Marks recorded</span>
            @endif
        </div>

        {{-- A superseded sitting stays visible and is labelled, because hiding
             it would misrepresent the record the school actually holds. --}}
        @if ($value['superseded'] ?? false)
            <div class="px-3 py-2 small" style="background:#fffbeb;color:#92400e;">
                <i class="bi bi-info-circle me-1"></i>
                A later sitting replaced this one. The result that counts is shown above it.
            </div>
        @endif

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="table-light text-uppercase text-secondary"
                            style="font-size:.7rem;letter-spacing:.05em;">
                            <th class="ps-4">Subject</th>
                            @if ($showLegacyColumns)
                                <th class="text-center">Class Work</th>
                                <th class="text-center">Home Work</th>
                                <th class="text-center">Test</th>
                                <th class="text-center">Exam</th>
                            @endif
                            <th class="text-center">Obtained</th>
                            <th class="text-center">Full</th>
                            <th class="text-center">Pass</th>
                            <th class="text-center">Grade</th>
                            <th class="text-center pe-4">Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($value['subjects'] as $subject)
                            @php $sp = $subject['is_pass'] ?? null; @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold small text-dark">{{ $subject['subject_name'] }}</div>
                                </td>
                                @if ($showLegacyColumns)
                                    <td class="text-center small">{{ $subject['class_work'] ?? '' }}</td>
                                    <td class="text-center small">{{ $subject['home_work'] ?? '' }}</td>
                                    <td class="text-center small">{{ $subject['test_work'] ?? '' }}</td>
                                    <td class="text-center small">{{ $subject['exam'] ?? '' }}</td>
                                @endif
                                <td class="text-center">
                                    {{-- An absent or exempt subject has no mark. A dash is
                                         the truth; a zero would be a score they did not get. --}}
                                    @if ($subject['obtained'] === null)
                                        <span class="text-muted">—</span>
                                    @else
                                        <span class="fw-bold text-dark">{{ $subject['obtained'] }}</span>
                                    @endif
                                </td>
                                <td class="text-center text-muted small">{{ $subject['full_marks'] }}</td>
                                <td class="text-center text-muted small">{{ $subject['pass_marks'] ?? '—' }}</td>
                                <td class="text-center">
                                    <span class="badge bg-primary bg-opacity-10 text-primary px-2">
                                        {{ $subject['grade'] ?? '—' }}
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    @if (($subject['status'] ?? null) === 'absent')
                                        <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary px-2">Absent</span>
                                    @elseif (($subject['status'] ?? null) === 'exempt')
                                        <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary px-2">Exempt</span>
                                    @elseif ($sp === true)
                                        <span class="badge rounded-pill bg-success bg-opacity-10 text-success px-2">Pass</span>
                                    @elseif ($sp === false)
                                        <span class="badge rounded-pill bg-danger bg-opacity-10 text-danger px-2">Fail</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-light border-top py-3">
            <div class="row g-3 text-center">

                <div class="col-6 col-md-3">
                    <div class="p-3 bg-white rounded-2 shadow-sm">
                        <div class="text-muted small mb-1">Grand Total</div>
                        <div class="fw-bold fs-5 text-dark">
                            {{ $value['total_obtained'] }}
                            <span class="text-muted fw-normal" style="font-size:.85rem;">/ {{ $value['total_full_marks'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="p-3 bg-white rounded-2 shadow-sm">
                        <div class="text-muted small mb-1">Percentage</div>
                        @if ($pct === null)
                            <div class="fw-bold fs-5 text-muted">—</div>
                        @else
                            <div class="fw-bold fs-5 text-{{ $pctColor }}">{{ number_format($pct, 1) }}%</div>
                            <div class="progress mt-1" style="height:4px;border-radius:2px;">
                                <div class="progress-bar bg-{{ $pctColor }}" style="width:{{ $pct }}%"></div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="p-3 bg-white rounded-2 shadow-sm">
                        {{-- GPA where the school produced one, otherwise the grade.
                             Neither is invented when the school configured neither. --}}
                        <div class="text-muted small mb-1">{{ $value['gpa'] !== null ? 'GPA' : 'Grade' }}</div>
                        <div class="fw-bold fs-4 text-primary">
                            {{ $value['gpa'] !== null ? number_format((float) $value['gpa'], 2) : ($value['grade'] ?? '—') }}
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="p-3 bg-white rounded-2 shadow-sm">
                        <div class="text-muted small mb-1">{{ $value['rank'] !== null ? 'Rank' : 'Final Status' }}</div>
                        @if ($value['rank'] !== null)
                            <div class="fw-bold fs-4 text-dark">{{ $value['rank'] }}</div>
                        @elseif ($isPass === true)
                            <span class="badge bg-success fs-6 px-3 fw-bold">PASS</span>
                        @elseif ($isPass === false)
                            <span class="badge bg-danger fs-6 px-3 fw-bold">FAIL</span>
                        @else
                            <span class="text-muted small">No pass/fail</span>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>
@empty
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-award d-block mb-2 text-muted" style="font-size:2.5rem;opacity:.3;"></i>
            <div class="fw-semibold small text-muted">No results published yet</div>
            <div class="text-muted" style="font-size:.78rem;">
                Results appear here once your school publishes them.
            </div>
        </div>
    </div>
@endforelse
