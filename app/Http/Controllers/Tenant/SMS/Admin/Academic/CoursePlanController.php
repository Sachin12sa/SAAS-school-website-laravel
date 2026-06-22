<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Academic;

use App\Http\Controllers\Controller;
use App\Models\Academic\CoursePlan;
use App\Models\Academic\CoursePlanUnit;
use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\ClassSubjectModel;
use App\Models\ExamTerm;
use App\Models\SiteSetting;
use App\Services\Academic\CoursePlanAnalyticsService;
use App\Services\Academic\CoursePlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CoursePlanController extends Controller
{
    public function __construct(
        private CoursePlanService $service,
        private CoursePlanAnalyticsService $analytics
    ) {}

    /** List course plans for the current teacher or all (coordinator). */
    public function index(Request $request)
    {
        $user = Auth::user();
        $sessionId = (int)request('session_id', AcademicSessionModel::getCurrent()?->id);

        $showTemplates = $request->boolean('templates');

        $query = CoursePlan::with([
                'subject:id,name', 'classModel:id,name', 'teacher:id,name',
                'program:id,name', 'programLevel:id,label', 'batch:id,name',
            ]);

        if ($showTemplates) {
            // Shared department library — all templates in the tenant, any teacher/session.
            $query->where('is_template', true);
        } else {
            $query->where('academic_session_id', $sessionId)->where('is_template', false);
            // Teachers see only their own plans; admins/coordinators see all.
            if ((int) $user->user_type === 2) {
                $query->where('teacher_id', $user->id);
            }
            if ($request->filled('class_id')) {
                $query->where('class_id', $request->class_id);
            }
        }

        $plans    = $query->latest()->paginate(20)->withQueryString();
        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $classes  = ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();
        $templateCount = CoursePlan::where('is_template', true)->count();

        return view('tenant.sms.admin.academic.course_plan.index', compact('plans', 'sessions', 'classes', 'sessionId', 'showTemplates', 'templateCount'));
    }

    /** Create form. */
    public function create()
    {
        $classSubjects = ClassSubjectModel::with(['classModel', 'subject'])
            ->where('is_delete', 0)->get();
        $sessions = AcademicSessionModel::orderByDesc('start_date')->get();
        $currentSession = AcademicSessionModel::getCurrent();

        // Higher-Ed: Program → Level (semester) → Subject (course) tree for cascading selects.
        $heEnabled = tenant()->hasFeature('higher_education');
        $hePrograms = $heEnabled
            ? \App\Models\HigherEd\Program::where('is_delete', 0)->where('status', 1)
                ->with([
                    'levels:id,program_id,level_number,label',
                    'levels.subjects:id,name,program_level_id,credit_hour',
                    'batches:id,program_id,name',
                ])->orderBy('name')->get()
            : collect();

        // "Use template" — seed the new plan's units from this template.
        $fromTemplate = request()->filled('from_template')
            ? CoursePlan::where('is_template', true)->find(request()->integer('from_template'))
            : null;

        return view('tenant.sms.admin.academic.course_plan.create', compact(
            'classSubjects', 'sessions', 'currentSession', 'heEnabled', 'hePrograms', 'fromTemplate'
        ));
    }

    /** Toggle a plan's department-template flag. */
    public function toggleTemplate(CoursePlan $coursePlan)
    {
        $this->authorizeView($coursePlan);
        $coursePlan->update(['is_template' => ! $coursePlan->is_template]);
        return back()->with('success', $coursePlan->is_template
            ? 'Saved as a department template — others can now build from it.'
            : 'Removed from department templates.');
    }

    /** If the request came from a template, copy its units into the new plan. */
    private function seedFromTemplate(Request $request, CoursePlan $plan): void
    {
        if (! $request->filled('from_template')) {
            return;
        }
        $template = CoursePlan::where('is_template', true)->find($request->integer('from_template'));
        if ($template && $template->id !== $plan->id) {
            $this->service->copyUnitsFrom($template, $plan);
        }
    }

    /** Store a new course plan (K-12 or Higher-Ed). */
    public function store(Request $request)
    {
        // ── Higher-Ed (university) plan ──────────────────────────────────────
        if ($request->input('he_mode') === 'higher_ed') {
            $data = $request->validate([
                'program_id'          => 'required|exists:programs,id',
                'program_level_id'    => 'required|exists:program_levels,id',
                'batch_id'            => 'nullable|exists:batches,id',
                'subject_id'          => 'required|exists:subjects,id',
                'academic_session_id' => 'required|exists:academic_sessions,id',
                'title'               => 'required|string|max:200',
                'description'         => 'nullable|string',
                'course_outcomes_raw' => 'nullable|string|max:4000',
            ]);

            // One plan per program-level (semester) + course + session.
            $existing = CoursePlan::where('program_level_id', $data['program_level_id'])
                ->where('subject_id', $data['subject_id'])
                ->where('academic_session_id', $data['academic_session_id'])
                ->first();
            if ($existing) {
                return redirect()->route('admin.academic.course-plans.show', $existing)
                    ->with('warning', 'A course plan already exists for this course this semester — opening it.');
            }

            $data['course_outcomes'] = $this->parseOutcomes($request->input('course_outcomes_raw'));
            $plan = $this->service->createForHigherEd($data, Auth::id());
            $this->seedFromTemplate($request, $plan);
            return redirect()->route('admin.academic.course-plans.show', $plan)
                ->with('success', 'Course plan created. Now add units/modules.');
        }

        // ── K-12 plan ────────────────────────────────────────────────────────
        $data = $request->validate([
            'class_subject_id'      => 'required|exists:class_subjects,id',
            'academic_session_id'   => 'required|exists:academic_sessions,id',
            'title'                 => 'required|string|max:200',
            'description'           => 'nullable|string',
            'total_planned_periods' => 'nullable|integer|min:1',
            'total_weightage_marks' => 'nullable|integer|min:0|max:100',
        ]);

        // One plan per class-subject + session (the cp_unique constraint). Redirect
        // to the existing plan instead of throwing a raw duplicate-key 500.
        $existing = CoursePlan::where('class_subject_id', $data['class_subject_id'])
            ->where('academic_session_id', $data['academic_session_id'])
            ->first();
        if ($existing) {
            return redirect()->route('admin.academic.course-plans.show', $existing)
                ->with('warning', 'A course plan already exists for this class-subject this session — opening it.');
        }

        $plan = $this->service->create($data, Auth::id());
        $this->seedFromTemplate($request, $plan);
        return redirect()->route('admin.academic.course-plans.show', $plan)->with('success', 'Course plan created. Now add units/chapters.');
    }

    /** Parse a CLO textarea (one outcome per line) into [{code, description}]. */
    private function parseOutcomes(?string $raw): ?array
    {
        if (! $raw) {
            return null;
        }
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));
        if (! $lines) {
            return null;
        }
        return array_map(
            fn ($line, $i) => ['code' => 'CLO' . ($i + 1), 'description' => $line],
            $lines,
            array_keys($lines)
        );
    }

    /** Show a plan with its units and progress. */
    public function show(CoursePlan $coursePlan)
    {
        $this->authorizeView($coursePlan);
        $coursePlan->load(['units.targetTerm', 'teacher:id,name', 'subject:id,name', 'classModel:id,name', 'feedbacks.from', 'program:id,name', 'programLevel:id,label', 'batch:id,name']);

        $progress = $this->analytics->progressReport($coursePlan);
        $examTerms = ExamTerm::orderBy('sort_order')->get();
        $sessions  = AcademicSessionModel::orderByDesc('start_date')->get();

        return view('tenant.sms.admin.academic.course_plan.show', compact('coursePlan', 'progress', 'examTerms', 'sessions'));
    }

    /** Clone this plan (and its units) into another academic session as a draft. */
    public function clonePlan(Request $request, CoursePlan $coursePlan)
    {
        $this->authorizeView($coursePlan);
        $targetId = (int) $request->validate([
            'target_session_id' => 'required|exists:academic_sessions,id',
        ])['target_session_id'];

        // Respect the one-plan-per-class-subject-per-session rule.
        $existing = CoursePlan::where('class_subject_id', $coursePlan->class_subject_id)
            ->where('academic_session_id', $targetId)
            ->first();
        if ($existing) {
            return redirect()->route('admin.academic.course-plans.show', $existing)
                ->with('warning', 'A plan for this class-subject already exists in that session — opening it.');
        }

        $new = $this->service->clonePlan($coursePlan, $targetId, Auth::id());
        return redirect()->route('admin.academic.course-plans.show', $new)
            ->with('success', 'Course plan cloned with ' . $new->units()->count() . ' unit(s) as a new draft — review and submit.');
    }

    /** Store a unit within a plan. */
    public function storeUnit(Request $request, CoursePlan $coursePlan)
    {
        // Locked once submitted/approved — coordinator must send it back to edit.
        abort_unless($coursePlan->isEditable(), 422, 'This plan is locked (under review or approved). It must be in draft or revision to edit units.');

        // If editing an existing unit, it must belong to THIS plan (no cross-plan edits).
        if ($unitId = ($request->integer('unit_id') ?: null)) {
            abort_unless($coursePlan->units()->whereKey($unitId)->exists(), 404, 'Unit not found in this plan.');
        }

        $track = $coursePlan->level_track;

        $rules = [
            'title'                        => 'required|string|max:255',
            'sort_order'                   => 'nullable|integer|min:1',
            'estimated_teaching_periods'   => 'required|integer|min:1',
            'exam_weightage_marks'         => 'nullable|integer|min:0|max:100',
            'target_term_id'               => 'nullable|exists:exam_terms,id',
            'target_completion_date'       => 'nullable|date',
            'description'                  => 'nullable|string',
            'learning_resources'           => 'nullable|array',
        ];

        if ($track === CoursePlan::TRACK_ACADEMIC) {
            $rules += [
                'board_competency_code' => 'nullable|string|max:80',
                'sub_topics'            => 'nullable|string',
                'textbook_reference'    => 'nullable|string|max:255',
            ];
        } else {
            $rules += [
                'theme'                 => 'nullable|string|max:100',
                'sensory_activities'    => 'nullable|array',
                'behavioral_objectives' => 'nullable|array',
                'storybook_reference'   => 'nullable|string|max:255',
            ];
        }

        $data = $request->validate($rules);
        $data['created_by'] = Auth::id();

        $unit = $this->service->saveUnit($coursePlan, $data, $request->integer('unit_id') ?: null);
        $this->service->recalculateTotals($coursePlan);

        return back()->with('success', "Unit \"{$unit->title}\" saved.");
    }

    /** Delete a unit. */
    public function destroyUnit(CoursePlan $coursePlan, CoursePlanUnit $unit)
    {
        abort_if($unit->course_plan_id !== $coursePlan->id, 404);
        abort_unless($coursePlan->isEditable(), 422, 'This plan is locked (under review or approved).');
        $unit->delete();
        $this->service->recalculateTotals($coursePlan);
        return back()->with('success', 'Unit deleted.');
    }

    /** Teacher submits plan for coordinator review. */
    public function submitForReview(CoursePlan $coursePlan)
    {
        abort_unless($coursePlan->teacher_id === Auth::id(), 403);
        abort_unless($coursePlan->isSubmittable(), 422, 'Only draft or revision plans can be submitted.');
        abort_if($coursePlan->units()->count() === 0, 422, 'Add at least one unit before submitting for review.');
        $coursePlan->update(['status' => CoursePlan::STATUS_PENDING_REVIEW]);
        app(\App\Services\Academic\AcademicPlanNotifier::class)->coursePlanSubmitted($coursePlan);
        return back()->with('success', 'Plan submitted for coordinator review.');
    }

    /** Coordinator approves or requests revision. */
    public function review(Request $request, CoursePlan $coursePlan)
    {
        $data = $request->validate([
            'decision' => 'required|in:approved,revision_required',
            'feedback' => 'nullable|string|max:2000',
        ]);

        $this->service->submitReview($coursePlan, Auth::id(), $data['decision'], $data['feedback'] ?? null);
        $label = $data['decision'] === 'approved' ? 'approved ✓' : 'sent back for revision';
        return back()->with('success', "Course plan {$label}.");
    }

    /** Reorder units via drag-and-drop (AJAX). */
    public function reorderUnits(Request $request, CoursePlan $coursePlan)
    {
        $order = $request->validate(['order' => 'required|array'])['order'];
        $this->service->reorderUnits($coursePlan, $order);
        return response()->json(['success' => true]);
    }

    /** Coordinator analytics dashboard. */
    public function coordinatorDashboard(Request $request)
    {
        $sessionId = (int)request('session_id', AcademicSessionModel::getCurrent()?->id);
        $classId   = (int)request('class_id', 0);
        $classes   = ClassModel::where('is_delete', 0)->where('status', 0)->orderBy('id')->get();
        $sessions  = AcademicSessionModel::orderByDesc('start_date')->get();
        $pending   = app(CoursePlanAnalyticsService::class)->pendingApprovals();

        $overview = $classId
            ? $this->analytics->classOverview($classId, $sessionId)
            : collect();

        return view('tenant.sms.admin.academic.course_plan.coordinator', compact('overview', 'classes', 'sessions', 'sessionId', 'classId', 'pending'));
    }

    /** Printable course plan (browser print → PDF). */
    public function printPlan(CoursePlan $coursePlan)
    {
        $this->authorizeView($coursePlan);
        $coursePlan->load([
            'units.targetTerm', 'teacher:id,name', 'subject:id,name', 'classModel:id,name',
            'program:id,name', 'programLevel:id,label', 'batch:id,name', 'academicSession:id,name',
        ]);
        $progress = $this->analytics->progressReport($coursePlan);

        return view('tenant.sms.admin.academic.course_plan.print', [
            'coursePlan' => $coursePlan,
            'progress'   => $progress,
            'school'     => $this->schoolInfo(),
        ]);
    }

    /** School identity for print headers. */
    private function schoolInfo(): array
    {
        $rawLogo = SiteSetting::get('school_logo') ?: SiteSetting::get('logo');
        $logo = $rawLogo
            ? (str_starts_with($rawLogo, '/') || str_starts_with($rawLogo, 'http') ? url($rawLogo) : url(Storage::url($rawLogo)))
            : '';

        return [
            'name'    => SiteSetting::get('institute_name', tenant('name') ?? 'School'),
            'address' => SiteSetting::get('institute_address', ''),
            'phone'   => SiteSetting::get('institute_phone', ''),
            'email'   => SiteSetting::get('institute_email', ''),
            'logo'    => $logo,
        ];
    }

    private function authorizeView(CoursePlan $plan): void
    {
        $user = Auth::user();
        // Admin/coordinator sees all; teacher sees own
        if ((int) $user->user_type === 2 && $plan->teacher_id !== $user->id) {
            abort(403, 'You can only view your own course plans.');
        }
    }
}
