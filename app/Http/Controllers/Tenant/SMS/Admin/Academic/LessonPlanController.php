<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Academic;

use App\Http\Controllers\Controller;
use App\Models\Academic\CoursePlan;
use App\Models\Academic\CoursePlanUnit;
use App\Models\Academic\LessonPlan;
use App\Models\AcademicSessionModel;
use App\Models\SiteSetting;
use App\Services\Academic\LessonCascadeService;
use App\Services\Academic\LessonPlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LessonPlanController extends Controller
{
    public function __construct(
        private LessonPlanService $service,
        private LessonCascadeService $cascade
    ) {}

    /** List lesson plans for the current teacher. */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = LessonPlan::with(['unit:id,title', 'coursePlan.subject:id,name', 'coursePlan.classModel:id,name'])
            ->where('teacher_id', $user->id)
            ->when($request->date, fn ($q) => $q->whereDate('planned_date', $request->date))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderBy('planned_date')->orderBy('period_number');

        // Proxied plans (substitute teacher gets read access)
        $proxyPlans = LessonPlan::with(['teacher:id,name', 'unit:id,title', 'coursePlan.subject:id,name'])
            ->where('proxy_teacher_id', $user->id)
            ->whereDate('planned_date', now()->toDateString())
            ->whereNotIn('status', [LessonPlan::STATUS_EXECUTED])
            ->get();

        $plans = $query->paginate(15)->withQueryString();
        return view('tenant.sms.admin.academic.lesson_plan.index', compact('plans', 'proxyPlans'));
    }

    /** Create form for a lesson plan under a specific unit. */
    public function create(CoursePlanUnit $unit)
    {
        abort_unless($unit->coursePlan->isApproved(), 422, 'Course plan must be approved first.');
        return view('tenant.sms.admin.academic.lesson_plan.create', compact('unit'));
    }

    /** Store a new lesson plan. */
    public function store(Request $request, CoursePlanUnit $unit)
    {
        $data = $request->validate([
            'planned_date'               => 'required|date',
            'period_number'              => 'nullable|integer|min:1|max:12',
            'duration_minutes'           => 'nullable|integer|min:20|max:180',
            'learning_objectives'        => 'nullable|array',
            'learning_objectives.*.verb' => 'nullable|string|max:30',
            'learning_objectives.*.objective' => 'nullable|string|max:300',
            'instructional_materials'    => 'nullable|array',
            'hook_activity'              => 'nullable|string|max:1000',
            'hook_duration_minutes'      => 'nullable|integer|min:1|max:20',
            'teaching_steps'             => 'nullable|array',
            'teaching_steps.*.step'      => 'nullable|integer',
            'teaching_steps.*.method'    => 'nullable|string|max:50',
            'teaching_steps.*.description' => 'nullable|string|max:500',
            'teaching_steps.*.duration'  => 'nullable|integer|min:1',
            'assessment_description'     => 'nullable|string|max:1000',
            'assessment_duration_minutes'=> 'nullable|integer|min:1|max:30',
            'assessment_type'            => 'nullable|in:classwork,quiz,oral,practical,worksheet',
        ]);

        $lessonPlan = $this->service->create($unit, $data, Auth::id());
        return redirect()->route('admin.academic.lesson-plans.show', $lessonPlan)->with('success', 'Lesson plan created.');
    }

    /** Show lesson plan detail. */
    public function show(LessonPlan $lessonPlan)
    {
        $user = Auth::user();
        // Teachers see their own; proxy teacher sees when assigned; admin sees all
        if ((int) $user->user_type === 2 && ! $lessonPlan->isAccessibleBy($user->id)) {
            abort(403, 'You do not have access to this lesson plan.');
        }

        $lessonPlan->load(['unit.coursePlan.subject', 'teacher:id,name', 'logs', 'feedbacks.from', 'homework']);
        $isProxy = $lessonPlan->proxy_teacher_id === $user->id;

        return view('tenant.sms.admin.academic.lesson_plan.show', compact('lessonPlan', 'isProxy'));
    }

    /** Printable lesson plan (browser print → PDF). */
    public function print(LessonPlan $lessonPlan)
    {
        $user = Auth::user();
        if ((int) $user->user_type === 2 && ! $lessonPlan->isAccessibleBy($user->id)) {
            abort(403, 'You do not have access to this lesson plan.');
        }
        $lessonPlan->load(['unit.coursePlan.subject', 'unit.coursePlan.classModel', 'unit.coursePlan.program', 'unit.coursePlan.programLevel', 'teacher:id,name', 'homework']);

        $rawLogo = SiteSetting::get('school_logo') ?: SiteSetting::get('logo');
        $logo = $rawLogo
            ? (str_starts_with($rawLogo, '/') || str_starts_with($rawLogo, 'http') ? url($rawLogo) : url(Storage::url($rawLogo)))
            : '';

        return view('tenant.sms.admin.academic.lesson_plan.print', [
            'lessonPlan' => $lessonPlan,
            'school'     => [
                'name'    => SiteSetting::get('institute_name', tenant('name') ?? 'School'),
                'address' => SiteSetting::get('institute_address', ''),
                'phone'   => SiteSetting::get('institute_phone', ''),
                'email'   => SiteSetting::get('institute_email', ''),
                'logo'    => $logo,
            ],
        ]);
    }

    /** Teacher submits plan for review. */
    public function submitForReview(LessonPlan $lessonPlan)
    {
        $this->service->submitForReview($lessonPlan, Auth::id());
        return back()->with('success', 'Lesson plan submitted for coordinator review.');
    }

    /** Coordinator review (approve / revision). */
    public function review(Request $request, LessonPlan $lessonPlan)
    {
        $data = $request->validate([
            'decision' => 'required|in:approved,revision_required',
            'feedback' => 'nullable|string|max:2000',
        ]);
        $this->service->reviewDecision($lessonPlan, Auth::id(), $data['decision'], $data['feedback'] ?? null);
        $label = $data['decision'] === 'approved' ? 'approved ✓' : 'sent back for revision';
        return back()->with('success', "Lesson plan {$label}.");
    }

    /** Teacher logs post-lesson execution (reflection). */
    public function logExecution(Request $request, LessonPlan $lessonPlan)
    {
        $data = $request->validate([
            'execution_status'        => 'required|in:completed,partially_completed,delayed,cancelled',
            'teacher_note'            => 'nullable|string|max:2000',
            'actual_duration_minutes' => 'nullable|integer|min:1|max:300',
            'students_present'        => 'nullable|integer|min:0',
            'objectives_achieved'     => 'nullable|array',
            'next_action'             => 'nullable|in:continue,extend,remediate,skip',
            'next_action_note'        => 'nullable|string|max:500',
            // Optional homework push
            'homework.title'           => 'nullable|string|max:255',
            'homework.description'     => 'nullable|string',
            'homework.submission_date' => 'nullable|date',
            'homework.max_marks'       => 'nullable|numeric|min:0',
        ]);

        $log = $this->service->logExecution($lessonPlan, Auth::id(), $data);
        return back()->with('success', "Execution logged ({$log->execution_status}).");
    }

    /** Cascade shift: manually trigger when a class is cancelled. */
    public function cascadeShift(Request $request)
    {
        $data = $request->validate([
            'class_id'  => 'required|exists:classes,id',
            'from_date' => 'required|date',
        ]);

        $shifted = $this->cascade->shiftForward(
            (int)$data['class_id'],
            $data['from_date'],
            (int)($data['teacher_id'] ?? 0)
        );

        return back()->with('success', "{$shifted} lesson plan(s) shifted forward automatically.");
    }
}
