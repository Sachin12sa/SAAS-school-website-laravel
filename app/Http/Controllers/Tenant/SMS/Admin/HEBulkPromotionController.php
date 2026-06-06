<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSessionModel;
use App\Models\ExamModel;
use App\Models\HigherEd\LevelEnrollment;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\ProgramLevel;
use App\Services\AI\GradingService;
use App\Services\HigherEd\GpaCalculationService;
use App\Services\HigherEd\ProgramProgressionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\MarksRegisterModel;

/**
 * HEBulkPromotionController
 *
 * Handles bulk level advancement for Higher Education students.
 * Single students are handled by LevelEnrollmentController; this handles
 * the batch "advance all students in Level N to Level N+1" workflow.
 *
 * Flow:
 *   1. Admin selects Program + current Level (semester/year)
 *   2. Preview shows: student name, GPA, status (pass/fail/back/absent)
 *   3. Admin can override individual student decisions
 *   4. Run: advances all marked students to next level
 *
 * Business rules:
 *   - Students with status 'passed' → advance to next level
 *   - Students with status 'back'   → stay in current level, re-sit back subjects
 *   - Students with status 'failed' → stay in current level, repeat entire level
 *   - Students in final level       → mark programEnrollment as 'completed'
 *   - Exam results are read from marks_registers if exam_id provided
 */
class HEBulkPromotionController extends Controller
{
    public function __construct(
        private ProgramProgressionService $progression,
        private GpaCalculationService     $gpa,
    ) {}

    // ── Preview ──────────────────────────────────────────────────────────────
    public function preview(Request $request)
    {
        abort_unless(tenant()->hasFeature('higher_education'), 404);

        $programs   = \App\Models\HigherEd\Program::where('is_delete', 0)->orderBy('name')->get();
        $programId  = $request->filled('program_id') ? (int) $request->program_id : null;
        $levelId    = $request->filled('level_id')   ? (int) $request->level_id   : null;
        $examId     = $request->filled('exam_id')    ? (int) $request->exam_id    : null;

        $levels = $programId
            ? ProgramLevel::where('program_id', $programId)->orderBy('level_number')->get()
            : collect();

        $students   = collect();
        $marksByStudent = collect();
        $currentLevel = null;
        $exams = $programId ? ExamModel::where('is_delete', 0)->where('scope_type', 'higher_ed')->orderByDesc('id')->get() : collect();

        if ($programId && $levelId) {
            $currentLevel = ProgramLevel::find($levelId);

            // All current enrollments for this level that are in 'enrolled' status
            $students = LevelEnrollment::where('program_level_id', $levelId)
                ->whereIn('status', ['enrolled', 'back'])
                ->with(['programEnrollment.student', 'programEnrollment.batch'])
                ->get();

            // If exam selected, load marks for GPA calculation
            if ($examId) {
                $studentIds = $students->map(fn($le) => $le->programEnrollment?->student_id)->filter();
                $marksByStudent = MarksRegisterModel::where('exam_id', $examId)
                    ->whereIn('student_id', $studentIds)
                    ->get()
                    ->groupBy('student_id');
            }
        }

        return view('tenant.sms.admin.academic.he_promotion', [
            'programs'       => $programs,
            'programId'      => $programId,
            'levels'         => $levels,
            'levelId'        => $levelId,
            'currentLevel'   => $currentLevel,
            'students'       => $students,
            'exams'          => $exams,
            'examId'         => $examId,
            'marksByStudent' => $marksByStudent,
            'gpaService'     => $this->gpa,
            'header_title'   => 'Higher Education Bulk Level Promotion',
        ]);
    }

    // ── Run ──────────────────────────────────────────────────────────────────
    public function run(Request $request)
    {
        abort_unless(tenant()->hasFeature('higher_education'), 404);

        $request->validate([
            'level_id'           => ['required', 'integer', 'exists:program_levels,id'],
            'decisions'          => ['required', 'array'],
            'decisions.*'        => ['required', 'in:promote,back,failed,skip'],
            'back_subjects'      => ['nullable', 'array'],
            'back_subjects.*'    => ['nullable', 'array'],
        ]);

        $levelId   = (int) $request->level_id;
        $decisions = $request->decisions;     // [level_enrollment_id => 'promote'|'back'|'failed'|'skip']
        $backSubjects = $request->back_subjects ?? []; // [level_enrollment_id => [subject_id, ...]]

        $counters = ['promoted' => 0, 'back' => 0, 'failed' => 0, 'graduated' => 0, 'skipped' => 0];
        $errors   = [];

        DB::transaction(function () use ($levelId, $decisions, $backSubjects, &$counters, &$errors) {
            foreach ($decisions as $enrollmentId => $decision) {
                if ($decision === 'skip') { $counters['skipped']++; continue; }

                $levelEnrollment = LevelEnrollment::where('id', $enrollmentId)
                    ->where('program_level_id', $levelId)
                    ->whereIn('status', ['enrolled', 'back'])
                    ->first();

                if (! $levelEnrollment) { $errors[] = "Enrollment #{$enrollmentId} not found or already processed."; continue; }

                try {
                    match ($decision) {
                        'promote' => $this->handlePromote($levelEnrollment, $counters),
                        'back'    => $this->handleBack($levelEnrollment, $backSubjects[$enrollmentId] ?? [], $counters),
                        'failed'  => $this->handleFailed($levelEnrollment, $counters),
                    };
                } catch (\Throwable $e) {
                    $errors[] = "Enrollment #{$enrollmentId}: " . $e->getMessage();
                    $counters['skipped']++;
                }
            }
        });

        $msg = "HE Level promotion complete — {$counters['promoted']} promoted, "
             . "{$counters['back']} back exam, {$counters['failed']} failed/repeat, "
             . "{$counters['graduated']} graduated, {$counters['skipped']} skipped.";

        if (! empty($errors)) {
            $msg .= ' Errors: ' . implode('; ', array_slice($errors, 0, 3));
        }

        return redirect()->route('admin.academic.he-promotion', [
            'program_id' => ProgramLevel::find($levelId)?->program_id,
            'level_id'   => $levelId,
        ])->with(empty($errors) ? 'success' : 'warning', $msg);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function handlePromote(LevelEnrollment $le, array &$counters): void
    {
        $results = $this->gpa->calculateForLevel($le) ?? [];
        $next    = $this->progression->promoteToNextLevel($le, $results);

        if ($next === null) {
            $counters['graduated']++;
        } else {
            $counters['promoted']++;
        }
    }

    private function handleBack(LevelEnrollment $le, array $subjectIds, array &$counters): void
    {
        $this->progression->markAsBack($le, $subjectIds);
        $counters['back']++;
    }

    private function handleFailed(LevelEnrollment $le, array &$counters): void
    {
        $this->progression->markAsFailed($le);
        $counters['failed']++;
    }
}
