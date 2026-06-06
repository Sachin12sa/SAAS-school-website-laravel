<?php

namespace App\Services;

use App\Models\AcademicSessionModel;
use App\Models\ExamModel;
use App\Models\MarksRegisterModel;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * PromotionEligibilityService
 *
 * Reads exam results and automatically sets `users.promotion_status` on
 * every student in a session based on their marks.
 *
 * Status values:
 *   promoted    — passed all subjects
 *   failed      — failed one or more subjects (repeat year)
 *   conditional — passed overall but has back-exam subjects (proceed with caveat)
 *   graduated   — manually set for final-class students
 *   left        — manually set for withdrawn students
 *   pending     — not yet evaluated (default)
 *
 * This service is called:
 *   1. From the Academic Upgrade setup page ("Sync from Exam Results" button)
 *   2. Via an Artisan command for bulk re-evaluation
 *   3. Optionally after marks are confirmed (auto-trigger)
 */
class PromotionEligibilityService
{
    /**
     * Sync promotion_status for ALL students in a session based on a terminal exam.
     *
     * @param int $sessionId  The academic session to evaluate
     * @param int $examId     The terminal exam whose marks determine pass/fail
     * @param float $passThreshold  Minimum percentage to pass (default: use per-subject pass marks)
     * @return array{updated: int, promoted: int, failed: int, conditional: int, skipped: int}
     */
    public function syncFromExam(int $sessionId, int $examId, float $passThreshold = 0): array
    {
        $counters = ['updated' => 0, 'promoted' => 0, 'failed' => 0, 'conditional' => 0, 'skipped' => 0];

        // Load all mark records for this exam, grouped by student
        $marksByStudent = MarksRegisterModel::where('exam_id', $examId)
            ->get()
            ->groupBy('student_id');

        if ($marksByStudent->isEmpty()) {
            return $counters;
        }

        // Load students in this session
        $students = User::where('session_id', $sessionId)
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->whereIn('id', $marksByStudent->keys())
            ->get();

        DB::transaction(function () use ($students, $marksByStudent, $passThreshold, &$counters) {
            foreach ($students as $student) {
                $marks = $marksByStudent->get($student->id);
                if (! $marks || $marks->isEmpty()) {
                    $counters['skipped']++;
                    continue;
                }

                $status = $this->evaluateStudent($marks, $passThreshold);

                // Only update if status changed — preserve manual overrides (graduated/left)
                if (in_array($student->promotion_status, ['graduated', 'left'])) {
                    $counters['skipped']++;
                    continue;
                }

                User::withoutGlobalScope('tenant')
                    ->where('id', $student->id)
                    ->where('tenant_id', tenant('id'))
                    ->update(['promotion_status' => $status]);

                $counters['updated']++;
                $counters[$status === 'promoted' ? 'promoted' : ($status === 'failed' ? 'failed' : 'conditional')]++;
            }
        });

        return $counters;
    }

    /**
     * Evaluate a single student's marks and return their promotion status.
     */
    public function evaluateStudent(Collection $marks, float $passThreshold = 0): string
    {
        $failedSubjects    = 0;
        $absentSubjects    = 0;
        $conditionalSubjects = 0;

        foreach ($marks as $mark) {
            if ($mark->is_absent) {
                $absentSubjects++;
                $failedSubjects++;
                continue;
            }

            $theoryObtained    = (float) ($mark->theory_obtained    ?? 0);
            $practicalObtained = (float) ($mark->practical_obtained ?? 0);
            $theoryFull        = (float) ($mark->theory_full_marks   ?? 75);
            $practicalFull     = (float) ($mark->practical_full_marks ?? 25);
            $theoryPass        = (float) ($mark->theory_pass_marks   ?? $theoryFull * 0.35);
            $practicalPass     = (float) ($mark->practical_pass_marks ?? $practicalFull * 0.40);

            // Per-component pass check (NEB + most school models)
            $theoryFailed    = $theoryFull > 0 && $theoryObtained < $theoryPass;
            $practicalFailed = $practicalFull > 0 && $practicalObtained < $practicalPass;

            // Optional overall threshold
            $total     = $theoryObtained + $practicalObtained;
            $fullTotal = $theoryFull + $practicalFull;
            $pct       = $fullTotal > 0 ? ($total / $fullTotal) * 100 : 0;
            $belowThreshold = $passThreshold > 0 && $pct < $passThreshold;

            if ($theoryFailed || $practicalFailed || $belowThreshold) {
                // Determine if this is a back-exam eligible failure (failed practical only)
                // or a full fail (failed theory)
                if ($theoryFailed) {
                    $failedSubjects++;
                } else {
                    $conditionalSubjects++; // failed practical only = back exam eligible
                }
            }
        }

        if ($failedSubjects > 0 || $absentSubjects > 0) {
            return 'failed';
        }

        if ($conditionalSubjects > 0) {
            return 'conditional'; // passed theory, failed practical in some subjects
        }

        return 'promoted';
    }

    /**
     * Get promotion eligibility summary for a class (used in preview UI).
     */
    public function getClassSummary(int $sessionId, int $examId, int $classId): array
    {
        $marks = MarksRegisterModel::where('exam_id', $examId)
            ->where('class_id', $classId)
            ->get()
            ->groupBy('student_id');

        $students = User::where('session_id', $sessionId)
            ->where('class_id', $classId)
            ->where('user_type', 3)
            ->where('is_delete', 0)
            ->get();

        $summary = ['promoted' => 0, 'failed' => 0, 'conditional' => 0, 'no_marks' => 0];

        foreach ($students as $student) {
            $studentMarks = $marks->get($student->id);
            if (! $studentMarks || $studentMarks->isEmpty()) {
                $summary['no_marks']++;
                continue;
            }
            $status = $this->evaluateStudent($studentMarks);
            $summary[$status] = ($summary[$status] ?? 0) + 1;
        }

        return $summary;
    }
}
