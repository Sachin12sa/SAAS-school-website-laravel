@extends('tenant.sms.layouts.app')
@section('content')
@php
    use App\Models\Academic\CoursePlan;
    $statusBadge = [
        'draft' => 'secondary', 'pending_review' => 'warning',
        'approved' => 'success', 'revision_required' => 'danger',
    ][$coursePlan->status] ?? 'secondary';
    $isAcademic = $coursePlan->level_track === CoursePlan::TRACK_ACADEMIC;
    $velocityMap = ['on_track' => ['success','On Track'], 'slightly_behind' => ['warning','Slightly Behind'], 'critically_behind' => ['danger','Critically Behind']];
    $vel = $velocityMap[$progress['velocity']] ?? ['secondary','—'];
@endphp

<div class="app-content-header">
    <div class="container-fluid">

        <div class="row align-items-center mb-4">
            <div class="col-sm-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;background:rgba(13,148,136,.1);color:#0d9488;">
                        <i class="bi bi-journal-bookmark-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">{{ $coursePlan->title }}</h4>
                        <span class="text-muted small">
                            {{ $coursePlan->contextLabel() }} · {{ $coursePlan->subject?->name }}
                            · <span class="badge bg-light text-dark border">{{ ['preschool'=>'Pre-School','primary'=>'Primary','academic'=>'Secondary+','higher_ed'=>'University'][$coursePlan->level_track] ?? $coursePlan->level_track }}</span>
                            @if($coursePlan->isHigherEd() && $coursePlan->credit_hours)
                                · <span class="badge bg-light text-dark border">{{ rtrim(rtrim(number_format($coursePlan->credit_hours,2),'0'),'.') }} credit hrs</span>
                            @endif
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-sm-4 text-end">
                <form method="POST" action="{{ route('admin.academic.course-plans.template-toggle', $coursePlan) }}" class="d-inline">
                    @csrf
                    <button class="btn btn-sm {{ $coursePlan->is_template ? 'btn-warning' : 'btn-outline-warning' }}" title="Department template">
                        <i class="bi bi-star{{ $coursePlan->is_template ? '-fill' : '' }} me-1"></i>{{ $coursePlan->is_template ? 'Template' : 'Save as Template' }}
                    </button>
                </form>
                <a href="{{ route('admin.academic.course-plans.print', $coursePlan) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i>Print</a>
                <a href="{{ route('admin.academic.course-plans.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>
        </div>

        @include('tenant.sms.admin.academic._flash')

        <div class="row g-4">
            <div class="col-lg-8">

                {{-- Workflow bar --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <span class="text-muted small d-block">Status</span>
                            <span class="badge bg-{{ $statusBadge }} fs-6">{{ ucwords(str_replace('_',' ',$coursePlan->status)) }}</span>
                            @if($coursePlan->reviewed_at)
                                <span class="text-muted small ms-2">Reviewed {{ bs_date($coursePlan->reviewed_at, 'd M Y') }}</span>
                            @endif
                        </div>
                        <div class="d-flex gap-2">
                            @if(in_array($coursePlan->status, ['draft','revision_required']))
                                <form method="POST" action="{{ route('admin.academic.course-plans.submit', $coursePlan) }}">
                                    @csrf<button class="btn btn-sm btn-warning"><i class="bi bi-send me-1"></i>Submit for Review</button>
                                </form>
                            @endif
                            @if($coursePlan->status === 'pending_review')
                                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approveModal"><i class="bi bi-check-lg me-1"></i>Approve</button>
                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#revisionModal"><i class="bi bi-arrow-counterclockwise me-1"></i>Request Revision</button>
                            @endif
                            @if(($sessions ?? collect())->count())
                                <form method="POST" action="{{ route('admin.academic.course-plans.clone', $coursePlan) }}" class="d-flex gap-1"
                                    onsubmit="return confirm('Clone this plan and its units into the selected session as a new draft?')">
                                    @csrf
                                    <select name="target_session_id" class="form-select form-select-sm" style="width:auto;" required>
                                        <option value="">Clone to session…</option>
                                        @foreach($sessions as $s)
                                            @if($s->id !== $coursePlan->academic_session_id)
                                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-files me-1"></i>Clone</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                @if($coursePlan->description)
                    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
                        <h6 class="fw-semibold text-muted small text-uppercase mb-2">Overview</h6>
                        <p class="mb-0">{{ $coursePlan->description }}</p>
                    </div></div>
                @endif

                {{-- Course Learning Outcomes (Higher-Ed) --}}
                @if(!empty($coursePlan->course_outcomes))
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-bullseye me-2 text-secondary"></i>Course Learning Outcomes</h6></div>
                    <div class="card-body">
                        <ol class="mb-0 ps-3">
                            @foreach($coursePlan->course_outcomes as $clo)
                                <li class="mb-1"><span class="badge bg-light text-dark border me-1">{{ $clo['code'] ?? '' }}</span>{{ $clo['description'] ?? '' }}</li>
                            @endforeach
                        </ol>
                    </div>
                </div>
                @endif

                {{-- Units --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-semibold"><i class="bi bi-list-ol me-2 text-secondary"></i>{{ $isAcademic ? 'Chapters / Units' : 'Themes / Units' }}</h6>
                        <span class="badge bg-secondary">{{ $coursePlan->units->count() }} units · {{ $coursePlan->total_planned_periods }} periods</span>
                    </div>
                    <div class="card-body">
                        @forelse($coursePlan->units as $unit)
                            <div class="border rounded-3 p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h6 class="fw-semibold mb-1">{{ $unit->sort_order }}. {{ $unit->title }}</h6>
                                    <div class="d-flex gap-1 align-items-center">
                                        <span class="badge bg-{{ $unit->completion_status === 'completed' ? 'success' : ($unit->completion_status === 'in_progress' ? 'primary' : ($unit->completion_status === 'behind_schedule' ? 'danger' : 'secondary')) }}">
                                            {{ ucwords(str_replace('_',' ',$unit->completion_status)) }}
                                        </span>
                                        <form method="POST" action="{{ route('admin.academic.course-plans.units.destroy', [$coursePlan, $unit]) }}" onsubmit="return confirm('Delete this unit?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                                @if($unit->description)<p class="text-muted small mb-2">{{ $unit->description }}</p>@endif
                                <div class="d-flex flex-wrap gap-3 small text-muted mb-2">
                                    <span><i class="bi bi-clock me-1"></i>{{ $unit->estimated_teaching_periods }} periods ({{ $unit->actual_periods_executed }} done)</span>
                                    @if($unit->exam_weightage_marks)<span><i class="bi bi-award me-1"></i>{{ $unit->exam_weightage_marks }} marks</span>@endif
                                    @if($unit->targetTerm)<span><i class="bi bi-flag me-1"></i>{{ $unit->targetTerm->name }}</span>@endif
                                    @if($unit->target_completion_date)<span><i class="bi bi-calendar-check me-1"></i>{{ bs_date($unit->target_completion_date, 'd M Y') }}</span>@endif
                                </div>

                                {{-- Track-specific metadata --}}
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    @if($isAcademic)
                                        @if($unit->board_competency_code)<span class="badge bg-primary bg-opacity-10 text-primary"><i class="bi bi-upc-scan me-1"></i>{{ $unit->board_competency_code }}</span>@endif
                                        @if($unit->textbook_reference)<span class="badge bg-light text-dark border"><i class="bi bi-book me-1"></i>{{ $unit->textbook_reference }}</span>@endif
                                        @if($unit->sub_topics)<span class="badge bg-light text-dark border">{{ \Illuminate\Support\Str::limit($unit->sub_topics, 50) }}</span>@endif
                                    @else
                                        @if($unit->theme)<span class="badge bg-teal bg-opacity-10" style="background:rgba(13,148,136,.1);color:#0d9488;"><i class="bi bi-palette me-1"></i>{{ $unit->theme }}</span>@endif
                                        @foreach((array) $unit->sensory_activities as $act)<span class="badge bg-light text-dark border">{{ $act }}</span>@endforeach
                                        @foreach((array) $unit->behavioral_objectives as $obj)<span class="badge bg-info bg-opacity-10 text-info">{{ $obj }}</span>@endforeach
                                        @if($unit->storybook_reference)<span class="badge bg-light text-dark border"><i class="bi bi-book me-1"></i>{{ $unit->storybook_reference }}</span>@endif
                                    @endif
                                </div>

                                <div class="progress mb-2" style="height:6px;">
                                    @php $upct = $unit->estimated_teaching_periods > 0 ? round($unit->actual_periods_executed / $unit->estimated_teaching_periods * 100) : 0; @endphp
                                    <div class="progress-bar bg-{{ $upct >= 100 ? 'success' : 'info' }}" style="width: {{ min(100, $upct) }}%"></div>
                                </div>

                                @if($coursePlan->isApproved())
                                    <a href="{{ route('admin.academic.lesson-plans.create', $unit) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-plus-lg me-1"></i>Add Lesson Plan</a>
                                @endif
                            </div>
                        @empty
                            <p class="text-muted text-center py-3 mb-0">No units yet. Add the first chapter/theme below.</p>
                        @endforelse

                        {{-- Add unit form --}}
                        @if(in_array($coursePlan->status, ['draft','revision_required']))
                        <hr>
                        <h6 class="fw-semibold mb-3"><i class="bi bi-plus-circle me-2 text-secondary"></i>Add {{ $isAcademic ? 'Chapter / Unit' : 'Theme / Unit' }}</h6>
                        <form method="POST" action="{{ route('admin.academic.course-plans.units.store', $coursePlan) }}" id="addUnitForm">
                            @csrf
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control form-control-sm" required placeholder="{{ $isAcademic ? 'Unit 1: Mensuration' : 'My Environment' }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Periods <span class="text-danger">*</span></label>
                                    <input type="number" min="1" name="estimated_teaching_periods" class="form-control form-control-sm" value="1" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Weightage</label>
                                    <input type="number" min="0" max="100" name="exam_weightage_marks" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Target Term</label>
                                    <select name="target_term_id" class="form-select form-select-sm">
                                        <option value="">—</option>
                                        @foreach($examTerms as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label small mb-1">Description</label>
                                    <input type="text" name="description" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small mb-1">Target Date</label>
                                    <input type="date" name="target_completion_date" class="form-control form-control-sm">
                                </div>

                                @if($isAcademic)
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Board Competency Code</label>
                                        <input type="text" name="board_competency_code" class="form-control form-control-sm" placeholder="CDC-NP-MATH-10-01">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Textbook Reference</label>
                                        <input type="text" name="textbook_reference" class="form-control form-control-sm" placeholder="Pgs 45–72">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1">Sub-topics</label>
                                        <input type="text" name="sub_topics" class="form-control form-control-sm" placeholder="Cylinder, Surface Area">
                                    </div>
                                @else
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1">Theme</label>
                                        <input type="text" name="theme" class="form-control form-control-sm" placeholder="My Environment">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1">Sensory Activities <small class="text-muted">(comma)</small></label>
                                        <input type="text" data-array="sensory_activities" class="form-control form-control-sm" placeholder="sand-play, drawing">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1">Behavioral Objectives <small class="text-muted">(comma)</small></label>
                                        <input type="text" data-array="behavioral_objectives" class="form-control form-control-sm" placeholder="sharing, fine motor">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1">Storybook</label>
                                        <input type="text" name="storybook_reference" class="form-control form-control-sm">
                                    </div>
                                @endif
                            </div>
                            <div class="text-end mt-2">
                                <button class="btn btn-sm btn-secondary"><i class="bi bi-plus-lg me-1"></i>Add Unit</button>
                            </div>
                        </form>
                        @endif
                    </div>
                </div>

                {{-- Feedback thread --}}
                @if($coursePlan->feedbacks->count())
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-chat-left-text me-2 text-secondary"></i>Coordinator Feedback</h6></div>
                        <div class="card-body">
                            @foreach($coursePlan->feedbacks->sortByDesc('created_at') as $fb)
                                <div class="d-flex gap-3 mb-3">
                                    <span class="badge bg-{{ $fb->feedback_type === 'approval' ? 'success' : ($fb->feedback_type === 'revision' ? 'danger' : 'info') }} align-self-start">{{ ucfirst($fb->feedback_type) }}</span>
                                    <div>
                                        <div class="small fw-semibold">{{ $fb->from?->name ?? 'Coordinator' }} <span class="text-muted fw-normal">· {{ $fb->created_at->diffForHumans() }}</span></div>
                                        <p class="small text-muted mb-0">{{ $fb->message }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Progress sidebar --}}
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4" style="position:sticky;top:1rem;">
                    <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-graph-up me-2 text-secondary"></i>Progress</h6></div>
                    <div class="card-body text-center">
                        <div class="position-relative d-inline-block mb-3">
                            <svg width="140" height="140" viewBox="0 0 140 140">
                                <circle cx="70" cy="70" r="60" fill="none" stroke="#e2e8f0" stroke-width="12"/>
                                <circle cx="70" cy="70" r="60" fill="none" stroke="{{ $progress['red_flag'] ? '#ef4444' : '#10b981' }}" stroke-width="12"
                                    stroke-dasharray="{{ 2 * 3.14159 * 60 }}"
                                    stroke-dashoffset="{{ 2 * 3.14159 * 60 * (1 - min(100,$progress['overall_pct'])/100) }}"
                                    stroke-linecap="round" transform="rotate(-90 70 70)"/>
                            </svg>
                            <div class="position-absolute top-50 start-50 translate-middle">
                                <div class="fs-3 fw-bold">{{ $progress['overall_pct'] }}%</div>
                                <div class="small text-muted">complete</div>
                            </div>
                        </div>
                        <div class="row text-center g-2 mb-3">
                            <div class="col-6"><div class="border rounded-3 p-2"><div class="fs-5 fw-bold text-secondary">{{ $progress['total_planned'] }}</div><div class="small text-muted">Planned</div></div></div>
                            <div class="col-6"><div class="border rounded-3 p-2"><div class="fs-5 fw-bold text-success">{{ $progress['total_executed'] }}</div><div class="small text-muted">Executed</div></div></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Velocity</span>
                            <span class="badge bg-{{ $vel[0] }}">{{ $vel[1] }}</span>
                        </div>
                        @if($progress['red_flag'])
                            <div class="alert alert-danger small mt-3 mb-0"><i class="bi bi-exclamation-triangle me-1"></i>{{ $progress['behind_count'] }} unit(s) behind schedule</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Approve modal --}}
<div class="modal fade" id="approveModal" tabindex="-1"><div class="modal-dialog">
    <form method="POST" action="{{ route('admin.academic.course-plans.review', $coursePlan) }}" class="modal-content">
        @csrf <input type="hidden" name="decision" value="approved">
        <div class="modal-header"><h5 class="modal-title">Approve Course Plan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <label class="form-label small fw-semibold">Optional note to the teacher</label>
            <textarea name="feedback" class="form-control" rows="3" placeholder="Great roadmap — approved."></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Approve</button></div>
    </form>
</div></div>

{{-- Revision modal --}}
<div class="modal fade" id="revisionModal" tabindex="-1"><div class="modal-dialog">
    <form method="POST" action="{{ route('admin.academic.course-plans.review', $coursePlan) }}" class="modal-content">
        @csrf <input type="hidden" name="decision" value="revision_required">
        <div class="modal-header"><h5 class="modal-title">Request Revision</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <label class="form-label small fw-semibold">Feedback for the teacher <span class="text-danger">*</span></label>
            <textarea name="feedback" class="form-control" rows="4" required placeholder="e.g. Add more practical activities for this topic"></textarea>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger">Send Back</button></div>
    </form>
</div></div>

<script>
// Convert comma-separated [data-array] inputs into name="field[]" hidden inputs on submit
document.getElementById('addUnitForm')?.addEventListener('submit', function (e) {
    this.querySelectorAll('[data-array]').forEach(function (input) {
        var field = input.getAttribute('data-array');
        input.querySelectorAll && input.removeAttribute('name');
        (input.value || '').split(',').map(s => s.trim()).filter(Boolean).forEach(function (val) {
            var h = document.createElement('input');
            h.type = 'hidden'; h.name = field + '[]'; h.value = val;
            input.parentNode.appendChild(h);
        });
    });
});
</script>
@endsection
