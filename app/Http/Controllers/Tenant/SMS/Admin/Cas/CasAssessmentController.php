<?php

namespace App\Http\Controllers\Tenant\SMS\Admin\Cas;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\Cas\CasAssessment;
use App\Models\Cas\CurriculumUnit;
use App\Models\ClassModel;
use App\Models\User;
use App\Services\Cas\CasResultService;
use App\Services\Cas\CasSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * CAS Assessment Entry — the teacher/admin rating grid.
 * Students × learning-outcome indicators for one unit; each cell records the
 * regular rating and (for students at level 1-2) the after-support rating.
 */
class CasAssessmentController extends Controller
{
    public function __construct(private readonly CasResultService $results) {}

    /** Entry grid: class → subject → unit → students × indicators. */
    public function grid(Request $request)
    {
        $classId   = (int) $request->get('class_id');
        $subjectId = (int) $request->get('subject_id');
        $unitId    = (int) $request->get('unit_id');
        $sectionId = $request->filled('section_id') ? (int) $request->get('section_id') : null;

        $session = AcademicSessionModel::getCurrent();

        $units = ($classId && $subjectId)
            ? CurriculumUnit::forClassSubject($classId, $subjectId)
            : collect();

        $unit     = $unitId ? $units->firstWhere('id', $unitId) : null;
        $students = collect();
        $matrix   = collect();

        if ($unit && $session) {
            $unit->load('activeOutcomes');
            $students = User::getStudentClass($classId, $sectionId);
            $matrix   = $this->results->unitMatrix($unit, $students->pluck('id'), $session->id);
        }

        return view('tenant.sms.admin.cas.assess', [
            'header_title' => 'CAS Assessment Entry',
            'getClass'     => CasSettings::filterClasses(ClassModel::getClass()),
            'subjects'     => $classId ? $this->subjectsWithUnits($classId) : collect(),
            'units'        => $units,
            'unit'         => $unit,
            'students'     => $students,
            'matrix'       => $matrix,
            'session'      => $session,
            'classId'      => $classId,
            'subjectId'    => $subjectId,
            'sectionId'    => $sectionId,
            'levels'       => CasSettings::levelMap(),
            'supportThreshold' => CasSettings::supportThreshold(),
            'methods'      => CasAssessment::METHODS,
        ]);
    }

    /**
     * Batch save. Payload: ratings[<studentId>][<outcomeId>][regular|support|remarks|method]
     * Empty cells are skipped; a cleared rating deletes nothing (history-safe) but
     * updates to null when explicitly sent as "".
     */
    public function save(Request $request)
    {
        $request->validate([
            'unit_id'    => ['required', 'integer'],
            'ratings'    => ['required', 'array'],
        ]);

        $session = AcademicSessionModel::getCurrent();
        if (! $session) {
            return response()->json(['message' => 'No active academic session.'], 422);
        }

        $unit = CurriculumUnit::findOrFail((int) $request->unit_id);
        $validOutcomeIds = $unit->activeOutcomes()->pluck('id')->flip();

        // Batch-level method fallback (the grid sets one method per entry sitting).
        $batchMethod = array_key_exists((string) $request->input('method'), CasAssessment::METHODS)
            ? (string) $request->input('method') : null;

        $saved = 0;
        $errors = [];

        DB::transaction(function () use ($request, $session, $validOutcomeIds, $batchMethod, &$saved, &$errors) {
            foreach ($request->ratings as $studentId => $outcomes) {
                foreach ((array) $outcomes as $outcomeId => $cell) {
                    if (! isset($validOutcomeIds[(int) $outcomeId])) {
                        continue; // not part of this unit — ignore silently
                    }

                    $regular = self::rating($cell['regular'] ?? null);
                    $support = self::rating($cell['support'] ?? null);
                    $remarks = isset($cell['remarks']) ? trim((string) $cell['remarks']) : null;
                    $method  = (isset($cell['method']) && array_key_exists($cell['method'], CasAssessment::METHODS))
                        ? $cell['method'] : $batchMethod;

                    // Nothing entered and nothing stored → skip row entirely.
                    $existing = CasAssessment::where('academic_session_id', $session->id)
                        ->where('student_id', (int) $studentId)
                        ->where('learning_outcome_id', (int) $outcomeId)
                        ->first();

                    if (! $existing && $regular === null && $support === null && ! $remarks) {
                        continue;
                    }

                    if ($support !== null && $regular === null && ! $existing?->regular_rating) {
                        $errors[] = "Student #{$studentId}: re-assessment needs a regular rating first.";
                        continue;
                    }

                    $row = $existing ?? new CasAssessment([
                        'academic_session_id' => $session->id,
                        'student_id'          => (int) $studentId,
                        'learning_outcome_id' => (int) $outcomeId,
                    ]);

                    // Stamp dates only when the rating value actually changes.
                    if ($regular !== $row->regular_rating) {
                        $row->regular_rating = $regular;
                        $row->regular_date   = $regular !== null ? now()->toDateString() : null;
                    }
                    if ($support !== $row->support_rating) {
                        $row->support_rating = $support;
                        $row->support_date   = $support !== null ? now()->toDateString() : null;
                    }

                    if (array_key_exists('remarks', (array) $cell)) {
                        $row->remarks = $remarks ?: null;   // only touch remarks when the grid sent them
                    }
                    if ($method && ($regular !== null || $support !== null)) {
                        $row->method = $method;
                    }
                    $row->rated_by = Auth::id();
                    $row->save();
                    $saved++;
                }
            }
        });

        return response()->json([
            'message' => "Saved {$saved} rating(s)." . ($errors ? ' ' . count($errors) . ' skipped.' : ''),
            'errors'  => array_slice($errors, 0, 10),
        ]);
    }

    /** Remedial worklist: every student currently at effective level 1-2. */
    public function remedial(Request $request)
    {
        $classId = (int) $request->get('class_id');
        $session = AcademicSessionModel::getCurrent();

        $rows = collect();
        if ($classId && $session) {
            $rows = CasAssessment::query()
                ->where('cas_assessments.academic_session_id', $session->id)
                ->join('learning_outcomes', 'learning_outcomes.id', '=', 'cas_assessments.learning_outcome_id')
                ->join('curriculum_units', 'curriculum_units.id', '=', 'learning_outcomes.curriculum_unit_id')
                ->join('subjects', 'subjects.id', '=', 'curriculum_units.subject_id')
                ->join('users', 'users.id', '=', 'cas_assessments.student_id')
                ->where('curriculum_units.class_id', $classId)
                ->whereRaw('COALESCE(cas_assessments.support_rating, cas_assessments.regular_rating) <= ?', [CasSettings::supportThreshold()])
                ->orderBy('users.roll_number')
                ->get([
                    'cas_assessments.*',
                    'users.name as student_name', 'users.last_name as student_last_name', 'users.roll_number',
                    'subjects.name as subject_name',
                    'curriculum_units.title as unit_title',
                    'learning_outcomes.description as outcome_text',
                ]);
        }

        return view('tenant.sms.admin.cas.remedial', [
            'header_title' => 'CAS Remedial Worklist',
            'getClass'     => CasSettings::filterClasses(ClassModel::getClass()),
            'supportThreshold' => CasSettings::supportThreshold(),
            'classId'      => $classId,
            'rows'         => $rows,
            'session'      => $session,
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** Subjects of this class that actually have CAS units. */
    private function subjectsWithUnits(int $classId)
    {
        return $this->results->casSubjects($classId);
    }

    private static function rating($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $v = (int) $value;

        return ($v >= 1 && $v <= CasSettings::maxLevel()) ? $v : null;
    }
}
