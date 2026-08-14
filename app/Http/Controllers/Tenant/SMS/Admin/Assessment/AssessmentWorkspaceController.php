<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentResult;
use App\Models\User;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The four workspace hubs — Marks & Evaluation, Results, Reports, Analytics.
 *
 * Every other V2 screen so far has been reached *through* one assessment: you
 * opened an assessment, then entered its marks or read its ledger. That works
 * for someone who already knows which assessment they want, and fails for
 * everyone else — a teacher with six subjects across three exams had no screen
 * answering "what do I still owe?", and a principal had no screen answering
 * "what is waiting on me?".
 *
 * These hubs are the answer, and they are what makes the 7-item navigation
 * honest: without them, four of the seven items would have nowhere to point.
 *
 * Each is a work queue, not a report. They are ordered by what the reader must
 * do next, and they show nothing decorative.
 *
 * Authorization note: these hubs only ever *list*. Every action they link to is
 * authorised at its destination by AssessmentPolicy, which checks permission
 * AND lifecycle state. The hubs additionally hide rows a reader cannot act on,
 * so the queue is truthful — but hiding is a courtesy, never the control.
 */
class AssessmentWorkspaceController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private EntryService $entries) {}

    /**
     * Marks & Evaluation — the teacher's daily screen.
     *
     * Lists only assessments still open for entry, because a locked assessment
     * is not work anybody can do. Progress is per subject, so a teacher sees the
     * one subject they are behind on rather than a single blended percentage
     * that hides it.
     */
    public function marks(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        // Exam → Class → Section, straight to that class's grid. A teacher
        // opening this screen already knows which class they are entering; the
        // queue below is for whoever is chasing what is outstanding.
        if ($request->filled('assessment')) {
            return redirect()->route('admin.assessment.entry', array_filter([
                'assessment' => $request->integer('assessment'),
                'class'      => $request->integer('class') ?: null,
                'section'    => $request->integer('section') ?: null,
            ]));
        }

        $open = Assessment::current()
            ->whereIn('status', [AssessmentStatus::Draft->value, AssessmentStatus::Calculated->value])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->with(['subjects.subject:id,name', 'term'])
            ->orderByDesc('id')
            ->get();

        // One grouped query for the whole page instead of two per subject.
        // With a dozen assessments open, per-subject counting would otherwise
        // cost hundreds of round trips on the screen used most often.
        $counts = AssessmentEntry::whereIn('assessment_id', $open->pluck('id'))
            ->select(
                'assessment_subject_id',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'not_entered' THEN 1 ELSE 0 END) as pending")
            )
            ->groupBy('assessment_subject_id')
            ->get()
            ->keyBy('assessment_subject_id');

        $user = $request->user();

        $queue = $open->map(function (Assessment $assessment) use ($counts, $user) {
            $subjects = $assessment->subjects
                // A teacher's work queue is their own papers — by assignment,
                // not by writability, so a paper whose entry has been closed
                // still appears as done rather than vanishing.
                ->filter(fn ($subject) => $user->can('isAssignedToSubject', $subject))
                ->values()
                ->map(function ($subject) use ($counts) {
                    $row     = $counts[$subject->id] ?? null;
                    $total   = (int) ($row->total ?? 0);
                    $pending = (int) ($row->pending ?? 0);

                    return [
                        'subject'  => $subject,
                        'name'     => $subject->subject->name ?? ('Subject #'.$subject->subject_id),
                        'total'    => $total,
                        'done'     => $total - $pending,
                        // A subject nobody has opened has no rows at all. That
                        // is "not started", which is not the same as 0% of a
                        // started job — the view says so rather than drawing an
                        // empty bar.
                        'started'  => $total > 0,
                        'percent'  => $total > 0 ? (int) round(($total - $pending) / $total * 100) : 0,
                    ];
                });

            return [
                'assessment' => $assessment,
                'subjects'   => $subjects,
                'outstanding'=> $subjects->sum(fn ($s) => $s['total'] - $s['done']),
                'untouched'  => $subjects->reject(fn ($s) => $s['started'])->count(),
            ];
        })
        // Most outstanding work first — this screen is a queue, not a catalogue.
        ->sortByDesc(fn ($row) => $row['outstanding'] + $row['untouched'] * 1000)
        ->values();

        return view('tenant.sms.admin.assessment.hub_marks', [
            'header_title' => 'Marks & Evaluation',
            'queue'        => $queue,
            'types'        => AssessmentType::options(),
            'filters'      => $request->only(['type', 'q']),
            // The selector's options: everything still open for entry.
            'assessments'  => $open->map(fn ($a) => (object) ['id' => $a->id, 'name' => $a->name]),
            'classes'      => \App\Models\ClassModel::getClass(),
        ]);
    }

    /**
     * Schedule — every upcoming sitting, across all assessments.
     *
     * Scheduling had no home in the navigation: it was reachable only from
     * inside one assessment, so a coordinator could not answer "what is on this
     * week?" without opening each exam in turn.
     */
    public function schedule(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        // Exam → Class → Section is how scheduling actually starts: a
        // coordinator sits down to build Class 10's routine, not "the exam's"
        // routine. Picking all three here goes straight to that class's
        // subjects with their dates, instead of landing on a list of every
        // sitting in the school and hunting.
        if ($request->filled('assessment')) {
            return redirect()->route('admin.assessment.schedule', array_filter([
                'assessment' => $request->integer('assessment'),
                'class'      => $request->integer('class') ?: null,
                'section'    => $request->integer('section') ?: null,
            ]));
        }

        $sessions = \App\Models\Assessment\ExamSession::with([
                'assessment:id,name,type,status',
                'assessmentSubject.subject:id,name',
                'hall',
                'invigilator:id,name,last_name',
            ])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('session_date', '>=', $request->string('from')))
            ->when(! $request->filled('from'), fn ($q) => $q->whereDate('session_date', '>=', now()->toDateString()))
            ->orderBy('session_date')->orderBy('starts_at')
            ->get()
            ->groupBy(fn ($session) => $session->session_date?->toDateString());

        return view('tenant.sms.admin.assessment.hub_schedule', [
            'header_title' => 'Exam Schedule',
            'days'         => $sessions,
            // The selector's options. Anything not finished is schedulable —
            // a published exam's routine is history, not work.
            'assessments'  => Assessment::current()
                ->whereNotIn('status', [AssessmentStatus::Cancelled->value, AssessmentStatus::Published->value])
                ->orderByDesc('id')
                ->get(['id', 'name']),
            'classes'      => \App\Models\ClassModel::getClass(),
            // Assessments that have subjects but nothing scheduled — the queue
            // this screen exists to clear.
            'unscheduled'  => Assessment::current()
                ->whereNotIn('status', [AssessmentStatus::Cancelled->value, AssessmentStatus::Published->value])
                ->withCount('subjects')
                ->having('subjects_count', '>', 0)
                ->get()
                ->reject(fn ($a) => \App\Models\Assessment\ExamSession::where('assessment_id', $a->id)->exists())
                ->values(),
        ]);
    }

    /**
     * Results — the governance queue.
     *
     * Grouped by lifecycle stage rather than by date, because the stage IS the
     * question: what needs calculating, what needs checking, what needs
     * releasing. The next action shown on each row comes from the policy, so a
     * teacher sees the queue without seeing buttons they may not press.
     */
    public function results(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $user = $request->user();

        // Keyed by the backing value, not the enum case: PHP array keys are
        // int|string only, and `status` is cast to the enum on the model, so
        // the grouping compares ->value on both sides.
        $stages = [
            AssessmentStatus::Draft->value      => 'Being entered',
            AssessmentStatus::Calculated->value => 'Awaiting verification',
            AssessmentStatus::Verified->value   => 'Awaiting approval',
            AssessmentStatus::Approved->value   => 'Ready to publish',
            AssessmentStatus::Published->value  => 'Published',
            AssessmentStatus::Withheld->value   => 'Withheld',
        ];

        $all = Assessment::current()
            ->whereIn('status', array_keys($stages))
            ->with('term')
            ->orderByDesc('id')
            ->get();

        $groups = collect($stages)->map(fn ($label, $status) => [
            'label' => $label,
            'rows'  => $all->filter(fn (Assessment $a) => $a->status->value === $status)->map(fn (Assessment $a) => [
                'assessment' => $a,
                // Permission AND state, asked once per row in one place.
                'can'        => [
                    'calculate' => $user->can('calculate', $a),
                    'verify'    => $user->can('verify', $a),
                    'approve'   => $user->can('approve', $a),
                    'publish'   => $user->can('publish', $a),
                    'withhold'  => $user->can('withhold', $a),
                    'correct'   => $user->can('correct', $a),
                ],
            ])->values(),
        ]);

        return view('tenant.sms.admin.assessment.hub_results', [
            'header_title' => 'Results',
            'groups'       => $groups,
            // Anything actionable anywhere on the page, so the view can say
            // "nothing is waiting on you" honestly rather than showing an
            // empty toolbar.
            'hasAnyAction' => $groups->contains(
                fn ($g) => collect($g['rows'])->contains(fn ($r) => in_array(true, $r['can'], true))
            ),
        ]);
    }

    /**
     * Reports — marksheets and transcripts.
     *
     * Only published assessments are listed. A marksheet for an unpublished
     * result is a document that contradicts what the school has released, and
     * offering it here would invite exactly that mistake; the provisional
     * preview stays on the assessment itself, where its status is visible.
     */
    public function reports(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $published = Assessment::current()
            ->published()
            ->with('term')
            ->orderByDesc('published_at')
            ->get(['id', 'name', 'type', 'exam_term_id', 'published_at']);

        // Transcript lookup. Deliberately a search rather than a dropdown of
        // every student — a school with 1,200 children cannot use a dropdown.
        $search  = trim((string) $request->input('student'));
        $matches = collect();

        if ($search !== '') {
            $matches = User::where('user_type', 3)
                ->where('is_delete', 0)
                ->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%'.$search.'%')
                      ->orWhere('last_name', 'like', '%'.$search.'%')
                      ->orWhere('admission_number', 'like', '%'.$search.'%')
                      ->orWhere('roll_number', 'like', '%'.$search.'%');
                })
                ->orderBy('name')
                ->limit(25)
                ->get(['id', 'name', 'last_name', 'admission_number', 'roll_number', 'class_id']);
        }

        return view('tenant.sms.admin.assessment.hub_reports', [
            'header_title' => 'Reports',
            'published'    => $published,
            'search'       => $search,
            'matches'      => $matches,
        ]);
    }

    /**
     * Analytics — the three ledgers plus AI insight.
     *
     * Draft assessments are excluded: an analysis of marks that are still being
     * typed is a graph of an unfinished job, and reading it as fact is the
     * failure mode this screen exists to prevent.
     */
    public function analytics(Request $request)
    {
        $this->authorize('viewAny', Assessment::class);

        $assessments = Assessment::current()
            ->whereNotIn('status', [AssessmentStatus::Draft->value, AssessmentStatus::Cancelled->value])
            ->with('term')
            ->orderByDesc('id')
            ->get(['id', 'name', 'type', 'status', 'exam_term_id']);

        // Student counts in one grouped query rather than one per assessment.
        $students = AssessmentResult::whereIn('assessment_id', $assessments->pluck('id'))
            ->select('assessment_id', DB::raw('COUNT(*) as total'))
            ->groupBy('assessment_id')
            ->pluck('total', 'assessment_id');

        return view('tenant.sms.admin.assessment.hub_analytics', [
            'header_title' => 'Analytics',
            'assessments'  => $assessments,
            'students'     => $students,
            'hasAiInsight' => (bool) (tenant()?->hasFeature('ai_exam_insight')),
        ]);
    }
}
