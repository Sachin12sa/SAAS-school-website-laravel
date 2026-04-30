<?php

namespace App\Services;

use Illuminate\Support\Collection;

class GradingService
{
    public function gradeSubject(
        float $theoryObtained,
        float $practicalObtained,
        float $theoryFullMarks = 75,
        float $practicalFullMarks = 25,
        float $creditHour = 4,
        bool $isAbsent = false,
        ?float $theoryPassMarks = null,
        ?float $practicalPassMarks = null
    ): array {
        $theoryFullMarks = max($theoryFullMarks, 0);
        $practicalFullMarks = max($practicalFullMarks, 0);
        $theoryPassMarks ??= $theoryFullMarks * 0.35;
        $practicalPassMarks ??= $practicalFullMarks * 0.40;
        $fullMarks = max($theoryFullMarks + $practicalFullMarks, 1);
        $total = $isAbsent ? 0 : $theoryObtained + $practicalObtained;
        $percentage = round(($total / $fullMarks) * 100, 2);

        $theoryPass = $theoryFullMarks <= 0 || $theoryObtained >= $theoryPassMarks;
        $practicalPass = $practicalFullMarks <= 0 || $practicalObtained >= $practicalPassMarks;

        if ($isAbsent) {
            return $this->result('Abs', 0.0, 'Absent', $total, $percentage, $creditHour, false);
        }

        if (! $theoryPass || ! $practicalPass || $percentage < 35) {
            return $this->result('NG', 0.0, 'Not Graded', $total, $percentage, $creditHour, false);
        }

        return match (true) {
            $percentage >= 90 => $this->result('A+', 4.0, 'Outstanding', $total, $percentage, $creditHour),
            $percentage >= 80 => $this->result('A', 3.6, 'Excellent', $total, $percentage, $creditHour),
            $percentage >= 70 => $this->result('B+', 3.2, 'Very Good', $total, $percentage, $creditHour),
            $percentage >= 60 => $this->result('B', 2.8, 'Good', $total, $percentage, $creditHour),
            $percentage >= 50 => $this->result('C+', 2.4, 'Satisfactory', $total, $percentage, $creditHour),
            $percentage >= 40 => $this->result('C', 2.0, 'Acceptable', $total, $percentage, $creditHour),
            default => $this->result('D', 1.6, 'Basic/Pass', $total, $percentage, $creditHour),
        };
    }

    public function calculateSubjectGrade(
        float $theoryObtained,
        float $practicalObtained,
        object $subject,
        bool $isAbsent = false
    ): array {
        $creditHour = (float) (($subject->theory_credit_hour ?? 0) + ($subject->practical_credit_hour ?? 0));

        if ($creditHour <= 0) {
            $creditHour = (float) ($subject->credit_hour ?? 0);
        }

        return $this->gradeSubject(
            $theoryObtained,
            $practicalObtained,
            (float) ($subject->theory_full_marks ?? 75),
            (float) ($subject->practical_full_marks ?? 25),
            $creditHour > 0 ? $creditHour : 4,
            $isAbsent,
            (float) ($subject->theory_pass_marks ?? (($subject->theory_full_marks ?? 75) * 0.35)),
            (float) ($subject->practical_pass_marks ?? (($subject->practical_full_marks ?? 25) * 0.40))
        );
    }

    public function calculateGpa(Collection|array $subjectResults): array
    {
        $results = collect($subjectResults);
        $hasNg = $results->contains(fn ($result) => in_array($result['letter_grade'] ?? null, ['NG', 'Abs'], true));
        $creditTotal = (float) $results->sum(fn ($result) => (float) ($result['credit_hour'] ?? 0));

        if ($hasNg || $creditTotal <= 0) {
            return ['gpa' => 0.00, 'status' => 'NG'];
        }

        $weightedTotal = (float) $results->sum(
            fn ($result) => (float) ($result['grade_point'] ?? 0) * (float) ($result['credit_hour'] ?? 0)
        );

        return ['gpa' => round($weightedTotal / $creditTotal, 2), 'status' => 'Graded'];
    }

    private function result(
        string $letterGrade,
        float $gradePoint,
        string $remark,
        float $total,
        float $percentage,
        float $creditHour,
        bool $passed = true
    ): array {
        return [
            'letter_grade' => $letterGrade,
            'grade_point' => $gradePoint,
            'remark' => $remark,
            'total' => $total,
            'percentage' => $percentage,
            'credit_hour' => $creditHour,
            'passed' => $passed,
        ];
    }
}
