<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Assessment;

use App\Enums\EntryStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentSubject;
use App\Models\User;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * The marks grid — the one screen a teacher uses.
 *
 * Its shape follows the data: a subject with components gets one column per
 * component, a subject without gets a single column. No configuration flags,
 * no "show practical?" toggle — if there is no practical row there is no
 * practical column.
 *
 * All writing goes through EntryService, so the maximum-marks guard, the
 * absent-is-not-zero invariant and the entry lock apply identically here, in a
 * future import and in any API.
 */
class AssessmentEntryController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private EntryService $entries) {}

    public function index(Request $request, Assessment $assessment)
    {
        $this->authorize('view', $assessment);

        // Class first, because it decides which subjects exist: Class 10 sits
        // Accountancy and Class 11 sits Physics, so "the assessment's subjects"
        // is not a single list.
        $sectionId = $request->integer('section') ?: null;
        $classId   = $request->integer('class') ?: null;

        // A higher-ed exam is chosen by level, not class; the screen carries
        // whichever the scope uses.
        $levelId = $request->integer('level') ?: null;

        // A combined assessment folds other assessments' RESULTS and reads no
        // marks of its own. Offering a grid for it means everything typed here
        // is silently discarded at calculation — which is exactly what happened
        // on the live database: 11 marks entered, "Calculated 0 student
        // result(s)", and nothing to explain the gap.
        if ($assessment->type->usesSourceAssessments()) {
            return redirect()
                ->route('admin.assessment.sources', $assessment->id)
                ->with('error',
                    'This is a '.$assessment->typeLabel().' — its result is built from the exams it '
                    .'combines, not from marks entered against it. Enter marks on those exams, then '
                    .'calculate this one.');
        }

        $all = $assessment->subjects()->forScope($classId, $levelId)->with('components')->get();

        if ($all->isEmpty()) {
            // Distinguish the two reasons, because the fix is different: an
            // exam with no papers at all needs classes with subjects assigned,
            // while a chosen class with none needs that class set up.
            $hasAny = $assessment->subjects()->exists();

            return redirect()
                ->route('admin.assessment.show', $assessment->id)
                ->with('error', $hasAny
                    ? 'That class has no subjects on this assessment. Assign its subjects under '.
                      'Academics → Class Subjects, then add the class to the assessment again.'
                    : 'This assessment has no subjects yet. They are taken from what its classes '.
                      'study — check Academics → Class Subjects for the classes it covers.');
        }

        // The subjects that are THEIRS — not the ones they may write to right
        // now. A locked assessment must still show a teacher their own marks,
        // read-only, rather than turning them away. store() re-checks the
        // writable question, because a hidden option in a form is not an
        // access control.
        $subjects = $all->filter(
            fn ($s) => $request->user()->can('isAssignedToSubject', $s)
        )->values();

        if ($subjects->isEmpty()) {
            return redirect()
                ->route('admin.assessment.show', $assessment->id)
                ->with('error', 'You are not assigned to any subject in this assessment.');
        }

        // ── All-subjects mode (V1 parity) ────────────────────────────────────
        // V1's marks register put EVERY subject of the class on one grid, which
        // is how an exam officer copying from paper mark sheets works: one
        // student, straight across. V2 shipped only the per-subject grid, which
        // is right for a subject teacher and slow for whoever enters the lot.
        //
        // Both now exist. The subject list is already filtered by what this
        // user may enter, so a teacher's "all" is only their own papers — the
        // mode changes the layout, never the authorization.
        if ($request->boolean('all')) {
            return $this->allSubjects($request, $assessment, $subjects, $sectionId, $classId);
        }

        $subject = $request->filled('subject')
            ? $subjects->firstWhere('id', (int) $request->integer('subject'))
            : $subjects->first();

        if ($subject === null && $request->filled('subject')) {
            // The class selector carries the current subject through as a
            // hidden field, so switching class submits a subject that belongs
            // to the class you just LEFT. That is not an error and certainly
            // not a 404 — it is the ordinary consequence of changing class, and
            // it hit a real user on /entry?subject=39&class=6 where subject 39
            // is a Class 1 paper.
            //
            // The distinction that keeps the original guard intact: a subject
            // that is theirs but filtered out by the class simply falls back to
            // that class's first paper — they can see those anyway. A subject
            // that is not theirs, or not on this assessment at all, still 404s,
            // so probing ids still reveals nothing.
            $theirs = $assessment->subjects()->with('components')->get()
                ->first(fn ($s) => (int) $s->id === (int) $request->integer('subject')
                    && $request->user()->can('isAssignedToSubject', $s));

            if ($theirs !== null) {
                $subject = $subjects->first();
            }
        }

        // 404 rather than 403 when the id is not theirs: a teacher probing ids
        // should not learn which subjects exist in the assessment.
        abort_if($subject === null, 404);

        // Paginated, not the whole roll. A class of 60 fits on one page and a
        // filtered section fits on one page; an assessment covering six classes
        // does not, and rendering 1,200 rows of inputs is how this screen runs a
        // process out of memory before it ever reaches the browser.
        $students = $this->rosterPage($request, $assessment, $sectionId, $classId);

        // Existing values keyed [student][component-or-0] so the blade can read
        // a cell without another query per row. Scoped to the students actually
        // on this page — reading every entry for the subject would undo the
        // point of paginating.
        $existing = AssessmentEntry::where('assessment_subject_id', $subject->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->keyBy(fn ($r) => (int) ($r->assessment_component_id ?? 0)));

        return view('tenant.sms.admin.assessment.entry', [
            'header_title' => 'Marks Entry — '.$assessment->name,
            'assessment'   => $assessment,
            'subjects'     => $subjects,
            'subject'      => $subject,
            'components'   => $subject->components,
            'students'     => $students,
            'existing'     => $existing,
            'statuses'     => EntryStatus::options(),
            'locked'       => $assessment->isLockedForEntry(),
            'canEnter'     => $request->user()->can('enterMarks', $assessment),
            // Offered only where it does something: entry closed, and this is
            // their paper.
            'canRequestCorrection' => $request->user()->can('requestCorrection', $subject),
            'progress'     => $this->entries->progress($assessment, $subject->id),
            'sections'     => $this->sectionsFor($assessment, $classId),
            'sectionId'    => $sectionId,
            'classes'      => $this->classesFor($assessment),
            'classId'      => $classId,
        ]);
    }

    /**
     * One page of the roster.
     *
     * 50 students is about a class and a half — enough that a teacher filling in
     * one section never pages at all, small enough that six classes of 200 does
     * not build a megabyte of HTML inputs.
     *
     * Saving posts only the rows on the page, which is already how the store
     * actions work: they iterate what was submitted, so paging cannot blank the
     * students on the other pages.
     */
    private function rosterPage(Request $request, Assessment $assessment, ?int $sectionId, ?int $classId)
    {
        $query = $assessment->enrolledStudentsQuery($sectionId, $classId);

        if ($query === null) {
            // No classes on the assessment: an empty page, not the whole school.
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 50, 1, [
                'path' => $request->url(), 'query' => $request->query(),
            ]);
        }

        return $query
            ->paginate(50, ['id', 'name', 'last_name', 'roll_number', 'admission_number', 'class_id', 'section_id'])
            ->withQueryString();
    }

    /**
     * One row per student, one column per subject — V1's marks register.
     *
     * Only subjects WITHOUT components appear as a single editable column; a
     * subject split into theory and practical cannot be honestly represented by
     * one cell, so those are linked out to their own grid rather than being
     * flattened into a number that means nothing.
     */
    private function allSubjects(Request $request, Assessment $assessment, $subjects, ?int $sectionId = null, ?int $classId = null)
    {
        $students = $this->rosterPage($request, $assessment, $sectionId, $classId);

        // V1's register showed theory and internal side by side, so two fitted
        // a column. Applying a school's own mark scheme can legitimately produce
        // three — Theory + Internal + Attendance is an ordinary Nepali split —
        // so three fit here too. Beyond that a row cannot be read across a page,
        // and those subjects keep their own grid rather than being squeezed
        // into an unreadable one.
        $simple  = $subjects->filter(fn ($s) => $s->components->count() <= 3)->values();
        $complex = $subjects->filter(fn ($s) => $s->components->count() > 3)->values();

        // One query for the whole grid rather than one per subject. Entries are
        // grouped student → subject → rows, so a cell can find its component.
        $existing = AssessmentEntry::whereIn('assessment_subject_id', $simple->pluck('id'))
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->groupBy('assessment_subject_id'));

        return view('tenant.sms.admin.assessment.entry_all', [
            'header_title' => 'Marks Register — '.$assessment->name,
            'assessment'   => $assessment,
            'subjects'     => $simple,
            'splitSubjects'=> $complex,
            'students'     => $students,
            'existing'     => $existing,
            'statuses'     => EntryStatus::options(),
            'locked'       => $assessment->isLockedForEntry(),
            'canEnter'     => $request->user()->can('enterMarks', $assessment),
            'sections'     => $this->sectionsFor($assessment, $classId),
            'sectionId'    => $sectionId,
            'classes'      => $this->classesFor($assessment),
            'classId'      => $classId,
        ]);
    }

    /**
     * What a submitted cell actually means.
     *
     * The rule, and the bug it replaces:
     *
     * The status dropdown defaults to "Not entered" — the honest label for a
     * row nobody has touched. The save used to read that dropdown FIRST and the
     * typed number second, so a teacher who typed 45 and left the dropdown
     * alone, as everybody does, had the mark recorded as null. The screen then
     * said "Saved 8 mark(s)", because the loop counted rows it walked rather
     * than marks it wrote. Silent data loss with a success message on top.
     *
     * A typed number means a mark was entered. The dropdown exists to record
     * the EXCEPTIONS — absent, exempt, N/A, withheld — and those legitimately
     * carry no number, so they still win over a value left in the box:
     * otherwise marking somebody absent would quietly keep whatever was typed
     * before.
     *
     * @return array{0:EntryStatus,1:?float}  [status, value to store]
     */
    private function interpret(mixed $value, string $statusRaw): array
    {
        $typed = $value !== null && $value !== '';

        $status = $statusRaw !== '' ? EntryStatus::tryFrom($statusRaw) : null;

        // An exception was chosen deliberately: it wins, and carries no mark.
        if ($status && ! $status->expectsValue() && $status !== EntryStatus::NotEntered) {
            return [$status, null];
        }

        // Otherwise the box decides. A 0 is a score and must survive here.
        return $typed
            ? [EntryStatus::Entered, (float) $value]
            : [EntryStatus::NotEntered, null];
    }

    /** The classes this assessment covers — never the whole school. */
    private function classesFor(Assessment $assessment)
    {
        $ids = $assessment->scopes->pluck('class_id')->filter()->unique();

        return $ids->isEmpty()
            ? collect()
            : \App\Models\ClassModel::whereIn('id', $ids)->orderBy('id')->get(['id', 'name']);
    }

    /**
     * The sections actually covered by this assessment's classes.
     *
     * Offering every section in the school would let someone filter to a
     * section that has nobody in this assessment and conclude the roster is
     * broken.
     */
    private function sectionsFor(Assessment $assessment, ?int $classId = null)
    {
        $classIds = $assessment->scopes->pluck('class_id')->filter()->unique();

        // Narrowed to one class, only that class's sections are offerable.
        if ($classId !== null) {
            $classIds = $classIds->intersect([$classId]);
        }

        if ($classIds->isEmpty()) {
            return collect();
        }

        return \App\Models\ClassSectionModel::whereIn('class_id', $classIds)
            ->where('is_delete', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'class_id']);
    }

    /**
     * Save the all-subjects grid: cells[student][assessmentSubject] = mark.
     *
     * Every cell still goes through EntryService and every subject is still
     * authorised individually, so the wider layout grants nothing the
     * per-subject screen would not. A refused cell reports itself and the rest
     * of the register still saves.
     */
    public function storeAll(Request $request, Assessment $assessment)
    {
        $this->authorize('enterMarks', $assessment);

        $cells = $request->input('cells', []);

        $subjects = $assessment->subjects()->with('components')->get()->keyBy('id');
        $saved = 0;
        $errors = [];
        $denied = 0;

        foreach ($cells as $studentId => $row) {
            foreach ($row as $subjectId => $cell) {
                $subject = $subjects[(int) $subjectId] ?? null;
                if (! $subject || $subject->components->count() > 2) {
                    continue;   // richer subjects use their own grid
                }

                if (! $request->user()->can('enterMarksForSubject', $subject)) {
                    $denied++;
                    continue;
                }

                // A component-less subject posts one `value`; a subject with
                // components posts c{componentId} per cell, exactly as the
                // per-subject grid does — so both screens write the same shape.
                $targets = $subject->components->isEmpty()
                    ? ['value' => $subject]
                    : $subject->components->mapWithKeys(fn ($c) => ['c'.$c->id => $c])->all();

                $statusRaw = (string) ($cell['status'] ?? '');

                foreach ($targets as $key => $target) {
                    [$status, $value] = $this->interpret($cell[$key] ?? null, $statusRaw);

                    try {
                        $this->entries->record(
                            $target,
                            (int) $studentId,
                            $value,
                            $status,
                            $request->user(),
                        );

                        // Count MARKS, not rows walked — the same honesty the
                        // per-subject grid needed.
                        if ($status !== EntryStatus::NotEntered) {
                            $saved++;
                        }
                    } catch (\App\Services\Assessment\EntryException $e) {
                        $errors[] = ($subject->subject->name ?? 'Subject').': '.$e->getMessage();
                    }
                }
            }
        }

        if ($errors !== [] || $denied > 0) {
            return back()->with('error', trim(sprintf(
                'Saved %d mark(s). %s%s',
                $saved,
                $errors !== [] ? count($errors).' refused — '.implode(' | ', array_slice($errors, 0, 3)).'. ' : '',
                $denied > 0 ? $denied.' cell(s) were for subjects you are not assigned to.' : ''
            )));
        }

        return back()->with('success', "Saved {$saved} mark(s).");
    }

    public function store(Request $request, Assessment $assessment)
    {
        $this->authorize('enterMarks', $assessment);

        $data = $request->validate([
            'subject_id'             => ['required', 'integer'],
            'rows'                   => ['required', 'array'],
            'rows.*.status'          => ['nullable', 'string'],
            'rows.*.override_reason' => ['nullable', 'string', 'max:255'],
        ]);

        // Read the rows from the raw input, NOT from the validated set: the mark
        // cells are named dynamically (c{componentId}) so no rule can cover
        // them, and validate() returns only the keys it validated — taking rows
        // from $data would silently drop every mark on the page.
        $rows = $request->input('rows', []);

        $subject = AssessmentSubject::where('assessment_id', $assessment->id)
            ->findOrFail($data['subject_id']);

        // The real gate. index() hides subjects a teacher may not enter, but a
        // hidden <option> stops nobody who can post a form, so the subject is
        // authorised again here on the write path.
        $this->authorize('enterMarksForSubject', $subject);

        $components = $subject->components;
        $saved = 0;
        $errors = [];

        foreach ($rows as $studentId => $row) {
            $studentId = (int) $studentId;

            // One target per component, or the subject itself when it has none.
            $targets = $components->isEmpty()
                ? [0 => $subject]
                : $components->keyBy('id')->all();

            foreach ($targets as $componentId => $target) {
                $key   = $components->isEmpty() ? 'value' : 'c'.$componentId;
                [$status, $value] = $this->interpret($row[$key] ?? null, (string) ($row['status'] ?? ''));

                try {
                    $this->entries->record(
                        $target,
                        $studentId,
                        $value,
                        $status,
                        $request->user(),
                        $row['override_reason'] ?? null,
                    );

                    // Count MARKS, not rows walked. Reporting eight when eight
                    // nulls were written is how this went unnoticed for so long.
                    if ($status !== EntryStatus::NotEntered) {
                        $saved++;
                    }
                } catch (\App\Services\Assessment\EntryException $e) {
                    $errors[$studentId] = $e->getMessage();
                }
            }
        }

        // A bad cell must not discard the rest of the class's marks.
        return back()->with(
            $errors === [] ? 'success' : 'error',
            $errors === []
                ? "Saved {$saved} mark(s)."
                : "Saved {$saved} mark(s). ".count($errors).' row(s) had a problem: '.implode(' | ', array_slice($errors, 0, 3))
        );
    }

}
