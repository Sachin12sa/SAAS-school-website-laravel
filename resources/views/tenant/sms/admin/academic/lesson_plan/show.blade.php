@extends('tenant.sms.layouts.app')
@section('content')
@php
    $statusBadge = [
        'draft' => 'secondary', 'pending_review' => 'warning', 'approved' => 'success',
        'revision_required' => 'danger', 'executed' => 'info',
    ][$lessonPlan->status] ?? 'secondary';
@endphp
<div class="app-content-header">
    <div class="container-fluid">

        @if($isProxy)
            <div class="alert d-flex align-items-center gap-2 border-0 shadow-sm mb-4"
                 style="background:rgba(6,182,212,.12);border:1px solid rgba(6,182,212,.3)!important;color:#0e7490;">
                <i class="bi bi-person-badge fs-4"></i>
                <div><strong>Substitute / Proxy View (read-only)</strong><br>
                    <span class="small">Covering for <strong>{{ $lessonPlan->teacher?->name }}</strong>. Teach exactly what's outlined below.</span></div>
            </div>
        @endif

        <div class="row align-items-center mb-4">
            <div class="col-sm-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:46px;height:46px;font-size:1.4rem;background:rgba(99,102,241,.1);color:#6366f1;">
                        <i class="bi bi-easel2-fill"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-semibold text-dark">{{ $lessonPlan->unit?->title ?? 'Lesson Plan' }}</h4>
                        <span class="text-muted small">
                            {{ bs_date($lessonPlan->planned_date, 'd M Y') }}
                            @if($lessonPlan->period_number) · Period {{ $lessonPlan->period_number }}@endif
                            · {{ $lessonPlan->duration_minutes }} min
                            · {{ $lessonPlan->unit?->coursePlan?->subject?->name }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-sm-4 text-end">
                <a href="{{ route('admin.academic.lesson-plans.print', $lessonPlan) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i>Print</a>
                <a href="{{ route('admin.academic.lesson-plans.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
            </div>
        </div>

        @include('tenant.sms.admin.academic._flash')

        <div class="row g-4">
            <div class="col-lg-8">
                {{-- Workflow --}}
                @unless($isProxy)
                <div class="card border-0 shadow-sm mb-4"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <span class="text-muted small d-block">Status</span>
                        <span class="badge bg-{{ $statusBadge }} fs-6">{{ ucwords(str_replace('_',' ',$lessonPlan->status)) }}</span>
                    </div>
                    <div class="d-flex gap-2">
                        @if(in_array($lessonPlan->status, ['draft','revision_required']))
                            <form method="POST" action="{{ route('admin.academic.lesson-plans.submit', $lessonPlan) }}">@csrf<button class="btn btn-sm btn-warning"><i class="bi bi-send me-1"></i>Submit for Review</button></form>
                        @endif
                        @if($lessonPlan->status === 'pending_review')
                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#lpApprove"><i class="bi bi-check-lg me-1"></i>Approve</button>
                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#lpRevision"><i class="bi bi-arrow-counterclockwise me-1"></i>Request Revision</button>
                        @endif
                        @if(in_array($lessonPlan->status, ['approved','executed']))
                            <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#lpLog"><i class="bi bi-journal-check me-1"></i>Log Execution</button>
                        @endif
                    </div>
                </div></div>
                @endunless

                {{-- 5E structure --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-list-check me-2 text-secondary"></i>Lesson Structure</h6></div>
                    <div class="card-body">
                        <h6 class="fw-semibold small"><span class="badge bg-primary me-2">1</span>Learning Objectives</h6>
                        <ul class="ps-4 text-muted">
                            @forelse((array) $lessonPlan->learning_objectives as $o)
                                <li><span class="badge bg-light text-dark border me-1">{{ $o['verb'] ?? '' }}</span>{{ $o['objective'] ?? '' }}</li>
                            @empty <li>—</li> @endforelse
                        </ul>

                        <h6 class="fw-semibold small mt-3"><span class="badge bg-secondary me-2">2</span>Instructional Materials</h6>
                        <div class="ps-4 mb-2">
                            @forelse((array) $lessonPlan->instructional_materials as $m)
                                <span class="badge bg-light text-dark border me-1">{{ is_array($m) ? ($m['label'] ?? json_encode($m)) : $m }}</span>
                            @empty <span class="text-muted">—</span> @endforelse
                        </div>

                        <h6 class="fw-semibold small mt-3"><span class="badge bg-info me-2">3</span>Hook / Minds-On <span class="text-muted">({{ $lessonPlan->hook_duration_minutes }} min)</span></h6>
                        <div class="ps-4 text-muted" style="white-space:pre-line;">{{ $lessonPlan->hook_activity ?: '—' }}</div>

                        <h6 class="fw-semibold small mt-3"><span class="badge bg-warning me-2">4</span>Teaching Methodology</h6>
                        <ol class="ps-4 text-muted">
                            @forelse((array) $lessonPlan->teaching_steps as $s)
                                <li><strong>{{ ucfirst($s['method'] ?? '') }}</strong> @if(!empty($s['duration']))<span class="text-muted">({{ $s['duration'] }} min)</span>@endif — {{ $s['description'] ?? '' }}</li>
                            @empty <li>—</li> @endforelse
                        </ol>

                        <h6 class="fw-semibold small mt-3"><span class="badge bg-success me-2">5</span>Assessment / Exit Ticket <span class="text-muted">({{ $lessonPlan->assessment_type }}, {{ $lessonPlan->assessment_duration_minutes }} min)</span></h6>
                        <div class="ps-4 text-muted" style="white-space:pre-line;">{{ $lessonPlan->assessment_description ?: '—' }}</div>

                        @if($lessonPlan->homework)
                            <div class="mt-3 p-3 rounded-3" style="background:rgba(13,148,136,.06);">
                                <h6 class="fw-semibold small mb-1"><i class="bi bi-house-door me-1 text-teal"></i>Homework (pushed to portal)</h6>
                                <div class="text-muted">{{ $lessonPlan->homework->title }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Reflection logs --}}
                @if($lessonPlan->logs->count())
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-journal-text me-2 text-secondary"></i>Execution Log</h6></div>
                        <div class="card-body">
                            @foreach($lessonPlan->logs as $log)
                                <div class="d-flex gap-3 mb-3">
                                    <span class="badge bg-{{ ['completed'=>'success','partially_completed'=>'warning','delayed'=>'danger','cancelled'=>'dark'][$log->execution_status] ?? 'secondary' }} align-self-start">{{ ucwords(str_replace('_',' ',$log->execution_status)) }}</span>
                                    <div>
                                        <div class="small fw-semibold">{{ $log->teacher?->name ?? 'Teacher' }} <span class="text-muted fw-normal">· {{ $log->logged_at?->diffForHumans() }}</span></div>
                                        @if($log->teacher_note)<p class="small text-muted mb-1">{{ $log->teacher_note }}</p>@endif
                                        <div class="small text-muted">
                                            @if($log->students_present !== null)<span class="me-2"><i class="bi bi-people me-1"></i>{{ $log->students_present }} present</span>@endif
                                            @if($log->next_action)<span class="badge bg-light text-dark border">Next: {{ ucfirst($log->next_action) }}</span>@endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Feedback --}}
                @if($lessonPlan->feedbacks->count())
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header border-bottom py-3"><h6 class="mb-0 fw-semibold"><i class="bi bi-chat-left-text me-2 text-secondary"></i>Coordinator Feedback</h6></div>
                        <div class="card-body">
                            @foreach($lessonPlan->feedbacks->sortByDesc('created_at') as $fb)
                                <div class="d-flex gap-3 mb-3">
                                    <span class="badge bg-{{ $fb->feedback_type === 'approval' ? 'success' : ($fb->feedback_type === 'revision' ? 'danger' : 'info') }} align-self-start">{{ ucfirst($fb->feedback_type) }}</span>
                                    <div><div class="small fw-semibold">{{ $fb->from?->name ?? 'Coordinator' }} <span class="text-muted fw-normal">· {{ $fb->created_at->diffForHumans() }}</span></div><p class="small text-muted mb-0">{{ $fb->message }}</p></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-semibold small text-uppercase text-muted mb-3">Details</h6>
                        <div class="d-flex justify-content-between py-1 small"><span class="text-muted">Teacher</span><span class="fw-semibold">{{ $lessonPlan->teacher?->name }}</span></div>
                        <div class="d-flex justify-content-between py-1 small"><span class="text-muted">Course Plan</span><span class="fw-semibold">{{ \Illuminate\Support\Str::limit($lessonPlan->unit?->coursePlan?->title, 24) }}</span></div>
                        <div class="d-flex justify-content-between py-1 small"><span class="text-muted">Class</span><span class="fw-semibold">{{ $lessonPlan->unit?->coursePlan?->classModel?->name }}</span></div>
                        <div class="d-flex justify-content-between py-1 small"><span class="text-muted">Date</span><span class="fw-semibold">{{ bs_date($lessonPlan->planned_date, 'd M Y') }}</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@unless($isProxy)
{{-- Approve --}}
<div class="modal fade" id="lpApprove" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('admin.academic.lesson-plans.review', $lessonPlan) }}" class="modal-content">
    @csrf<input type="hidden" name="decision" value="approved">
    <div class="modal-header"><h5 class="modal-title">Approve Lesson Plan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><label class="form-label small fw-semibold">Optional note</label><textarea name="feedback" class="form-control" rows="3"></textarea></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Approve</button></div>
</form></div></div>

{{-- Revision --}}
<div class="modal fade" id="lpRevision" tabindex="-1"><div class="modal-dialog"><form method="POST" action="{{ route('admin.academic.lesson-plans.review', $lessonPlan) }}" class="modal-content">
    @csrf<input type="hidden" name="decision" value="revision_required">
    <div class="modal-header"><h5 class="modal-title">Request Revision</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><label class="form-label small fw-semibold">Feedback <span class="text-danger">*</span></label><textarea name="feedback" class="form-control" rows="4" required></textarea></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Send Back</button></div>
</form></div></div>

{{-- Log execution --}}
<div class="modal fade" id="lpLog" tabindex="-1"><div class="modal-dialog modal-lg"><form method="POST" action="{{ route('admin.academic.lesson-plans.log', $lessonPlan) }}" class="modal-content">
    @csrf
    <div class="modal-header"><h5 class="modal-title">Post-Lesson Reflection</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Execution Status <span class="text-danger">*</span></label>
                <select name="execution_status" class="form-select form-select-sm" required>
                    @foreach(['completed','partially_completed','delayed','cancelled'] as $st)<option value="{{ $st }}">{{ ucwords(str_replace('_',' ',$st)) }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Students Present</label>
                <input type="number" min="0" name="students_present" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Actual Mins</label>
                <input type="number" min="1" name="actual_duration_minutes" class="form-control form-control-sm">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Teacher's Note</label>
                <textarea name="teacher_note" class="form-control form-control-sm" rows="2" placeholder="If delayed, why? What carries over?"></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Next Action</label>
                <select name="next_action" class="form-select form-select-sm">
                    @foreach(['continue','extend','remediate','skip'] as $a)<option value="{{ $a }}">{{ ucfirst($a) }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Next Action Note</label>
                <input type="text" name="next_action_note" class="form-control form-control-sm">
            </div>
            <div class="col-12"><hr class="my-1"><span class="small text-muted">Optional — push homework to student/parent portal:</span></div>
            <div class="col-md-6"><input type="text" name="homework[title]" class="form-control form-control-sm" placeholder="Homework title"></div>
            <div class="col-md-3"><input type="date" name="homework[submission_date]" class="form-control form-control-sm"></div>
            <div class="col-md-3"><input type="number" min="0" name="homework[max_marks]" class="form-control form-control-sm" placeholder="Max marks"></div>
            <div class="col-12"><textarea name="homework[description]" class="form-control form-control-sm" rows="2" placeholder="Homework description"></textarea></div>
        </div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-info text-white">Log Reflection</button></div>
</form></div></div>
@endunless
@endsection
