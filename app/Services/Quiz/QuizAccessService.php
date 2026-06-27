<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizAccessSetting;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Resolves whether the quiz is available to a student. The quiz is a Grade 1-10
 * product, and a school admin can switch it off per grade (default) or per class
 * (override). Resolution order: class override → grade default → on (for 1-10).
 */
class QuizAccessService
{
    public function __construct(private QuizGradeService $grades)
    {
    }

    public function studentEligible(User $student): bool
    {
        $grade = $this->grades->normalizeStudent($student);
        if (! $grade) {
            return false; // pre-primary, higher-ed, Class 11-12, or unassigned
        }

        $classId = $student->class_id ? (int) $student->class_id : null;

        if ($classId !== null) {
            $override = $this->settings()
                ->firstWhere(fn ($s) => $s->scope === QuizAccessSetting::SCOPE_CLASS && (int) $s->scope_id === $classId);
            if ($override) {
                return (bool) $override->is_enabled;
            }
        }

        $gradeRule = $this->settings()
            ->firstWhere(fn ($s) => $s->scope === QuizAccessSetting::SCOPE_GRADE && (int) $s->scope_id === (int) $grade);
        if ($gradeRule) {
            return (bool) $gradeRule->is_enabled;
        }

        return true;
    }

    /** grade => is_enabled (defaults to true when unset). */
    public function gradeMap(): array
    {
        $set = $this->settings()->where('scope', QuizAccessSetting::SCOPE_GRADE)->keyBy('scope_id');

        $map = [];
        for ($g = QuizGradeService::MIN_GRADE; $g <= QuizGradeService::MAX_GRADE; $g++) {
            $map[$g] = $set->has($g) ? (bool) $set[$g]->is_enabled : true;
        }

        return $map;
    }

    /** class_id => is_enabled, for classes the admin has explicitly overridden. */
    public function classOverrides(): array
    {
        return $this->settings()
            ->where('scope', QuizAccessSetting::SCOPE_CLASS)
            ->mapWithKeys(fn ($s) => [(int) $s->scope_id => (bool) $s->is_enabled])
            ->all();
    }

    private function settings(): Collection
    {
        return QuizAccessSetting::query()->get();
    }
}
