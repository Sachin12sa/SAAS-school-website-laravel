<?php

namespace App\Services\Quiz;

use App\Models\ClassModel;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class QuizGradeService
{
    public const MIN_GRADE = 1;
    public const MAX_GRADE = 10;

    public function options(): Collection
    {
        return collect(range(self::MIN_GRADE, self::MAX_GRADE))
            ->map(fn (int $grade) => [
                'id' => $grade,
                'label' => $this->label($grade),
            ]);
    }

    public function label(?int $grade): string
    {
        return $grade ? 'Grade ' . $grade : 'Any grade';
    }

    public function normalizeStudent(User $student): ?int
    {
        return $this->normalizeClassId($student->class_id ? (int) $student->class_id : null);
    }

    public function normalizeClassId(?int $classId): ?int
    {
        if (! $classId) {
            return null;
        }

        $className = $this->className($classId);
        if ($className) {
            $grade = $this->extractGrade($className);
            if ($grade) {
                return $grade;
            }
        }

        return $this->isValidGrade($classId) ? $classId : null;
    }

    public function isValidGrade(?int $grade): bool
    {
        return $grade !== null && $grade >= self::MIN_GRADE && $grade <= self::MAX_GRADE;
    }

    private function className(int $classId): ?string
    {
        if (! Schema::hasTable('classes')) {
            return null;
        }

        return ClassModel::withoutGlobalScope('tenant')
            ->where('id', $classId)
            ->value('name');
    }

    private function extractGrade(string $className): ?int
    {
        if (preg_match('/\b(?:class|grade)\s*(\d{1,2})\b/i', $className, $match)) {
            return $this->isValidGrade((int) $match[1]) ? (int) $match[1] : null;
        }

        if (preg_match('/\b(\d{1,2})\b/', $className, $match)) {
            return $this->isValidGrade((int) $match[1]) ? (int) $match[1] : null;
        }

        return null;
    }
}
