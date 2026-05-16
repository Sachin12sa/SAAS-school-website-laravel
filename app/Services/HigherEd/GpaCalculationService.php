<?php

namespace App\Services\HigherEd;

use App\Models\HigherEd\LevelEnrollment;
use App\Models\HigherEd\ProgramEnrollment;
use App\Models\HigherEd\SubjectEnrollment;

class GpaCalculationService
{
    /**
     * Calculate GPA for a single level and CGPA up to that level.
     * Returns ['gpa' => float, 'cgpa' => float, 'percentage' => float].
     */
    public function calculateForLevel(LevelEnrollment $levelEnrollment): array
    {
        $program = $levelEnrollment->programEnrollment->program;

        return match ($program->grading_system) {
            'gpa'        => $this->calcGpa($levelEnrollment),
            'percentage' => $this->calcPercentage($levelEnrollment),
            'neb'        => $this->calcNeb($levelEnrollment),
            default      => ['gpa' => null, 'cgpa' => null, 'percentage' => null],
        };
    }

    /**
     * Credit-hour weighted GPA (PU / KU system).
     * grade_point and credit_hours stored on subject_enrollments.
     */
    private function calcGpa(LevelEnrollment $levelEnrollment): array
    {
        $subjects = $levelEnrollment->subjectEnrollments()
            ->where('enrollment_type', 'regular')
            ->with('subject')
            ->get();

        $totalCredits       = 0;
        $totalGradePoints   = 0;

        foreach ($subjects as $se) {
            $credits     = $se->subject->theory_credit_hour + $se->subject->practical_credit_hour;
            $gradePoint  = $se->grade_point ?? 0;

            $totalCredits     += $credits;
            $totalGradePoints += $gradePoint * $credits;
        }

        $gpa = $totalCredits > 0 ? round($totalGradePoints / $totalCredits, 2) : null;

        // CGPA = average across all passed/current levels
        $cgpa = $this->calcCgpa($levelEnrollment->programEnrollment, $gpa);

        return [
            'gpa'        => $gpa,
            'cgpa'       => $cgpa,
            'percentage' => null,
        ];
    }

    /**
     * Simple percentage-based result (TU system).
     */
    private function calcPercentage(LevelEnrollment $levelEnrollment): array
    {
        $subjects = $levelEnrollment->subjectEnrollments()
            ->where('enrollment_type', 'regular')
            ->get();

        $totalObtained  = $subjects->sum('obtained_marks');
        $totalSubjects  = $subjects->count();

        // Full marks assumption: look at marks_registers or use subject theory+practical full marks
        // For now we calculate average of obtained_marks as percentage denominator
        $percentage = $totalSubjects > 0
            ? round($totalObtained / $totalSubjects, 2)
            : null;

        return [
            'gpa'        => null,
            'cgpa'       => null,
            'percentage' => $percentage,
        ];
    }

    /**
     * NEB grade system — maps letter grades to grade points.
     */
    private function calcNeb(LevelEnrollment $levelEnrollment): array
    {
        $gradeMap = [
            'A+' => 4.0, 'A' => 3.6, 'B+' => 3.2, 'B' => 2.8,
            'C+' => 2.4, 'C' => 2.0, 'D' => 1.6, 'NG' => 0.0,
        ];

        $subjects = $levelEnrollment->subjectEnrollments()
            ->where('enrollment_type', 'regular')
            ->get();

        $totalCredits     = 0;
        $totalGradePoints = 0;

        foreach ($subjects as $se) {
            $gp      = $gradeMap[$se->grade] ?? 0;
            $credits = 1; // NEB uses equal weight; override if subject credit_hours are set

            $totalCredits     += $credits;
            $totalGradePoints += $gp * $credits;
        }

        $gpa  = $totalCredits > 0 ? round($totalGradePoints / $totalCredits, 2) : null;
        $cgpa = $this->calcCgpa($levelEnrollment->programEnrollment, $gpa);

        return [
            'gpa'        => $gpa,
            'cgpa'       => $cgpa,
            'percentage' => null,
        ];
    }

    /**
     * CGPA = mean GPA across all completed levels + current.
     */
    private function calcCgpa(ProgramEnrollment $enrollment, ?float $currentGpa): ?float
    {
        if ($currentGpa === null) {
            return null;
        }

        $completedGpas = $enrollment->levelEnrollments()
            ->whereIn('status', ['passed'])
            ->whereNotNull('gpa')
            ->pluck('gpa')
            ->toArray();

        $allGpas = array_merge($completedGpas, [$currentGpa]);

        return round(array_sum($allGpas) / count($allGpas), 2);
    }

    /**
     * Assign a letter grade from a GPA value (4.0 scale).
     */
    public static function gradeFromGpa(float $gpa): string
    {
        return match (true) {
            $gpa >= 3.7 => 'A+',
            $gpa >= 3.3 => 'A',
            $gpa >= 3.0 => 'B+',
            $gpa >= 2.7 => 'B',
            $gpa >= 2.3 => 'C+',
            $gpa >= 2.0 => 'C',
            $gpa >= 1.6 => 'D',
            default      => 'F',
        };
    }

    /**
     * Assign a letter grade from a percentage (TU / NEB system).
     */
    public static function gradeFromPercentage(float $pct): string
    {
        return match (true) {
            $pct >= 90 => 'A+',
            $pct >= 80 => 'A',
            $pct >= 70 => 'B+',
            $pct >= 60 => 'B',
            $pct >= 50 => 'C+',
            $pct >= 40 => 'C',
            $pct >= 32 => 'D',
            default     => 'NG',
        };
    }
}
