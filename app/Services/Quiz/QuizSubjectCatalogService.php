<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizChapter;
use App\Models\Quiz\QuizQuestion;
use App\Models\Quiz\SchoolQuizSubject;
use App\Models\Quiz\StudentQuizSubject;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class QuizSubjectCatalogService
{
    /**
     * Curriculum category per subject id (Nepal CDC):
     *   core     = compulsory, available to every school
     *   optional = CDC elective — a school opts in per grade
     *   local    = school-specific (mother tongue / local curriculum)
     */
    public const CATEGORIES = [
        1 => 'core', 3 => 'core', 54 => 'core', 55 => 'core',
        57 => 'core', 153 => 'core', 157 => 'core',
        58 => 'optional', 59 => 'optional', 60 => 'optional', 61 => 'optional',
        94 => 'local',
    ];

    public function categoryOf(int $subjectId): string
    {
        return self::CATEGORIES[$subjectId] ?? 'optional';
    }

    private array $fallbackNames = [
        1 => 'Mathematics',
        3 => 'Social Studies',
        54 => 'English',
        55 => 'Nepali',
        57 => 'Health, Physical and Creative Arts',
        58 => 'Computer Science',
        59 => 'Optional Mathematics',
        60 => 'Accountancy',
        61 => 'Economics',
        94 => 'Mother Tongue or Local Curriculum',
        153 => 'Hamro Serofero',
        157 => 'Science and Technology',
    ];

    private array $inferredNames = [];

    public function options(?int $grade = null): Collection
    {
        if (! Schema::hasTable('quiz_questions')) {
            return collect();
        }

        // Optional/local subjects this school has switched on for the grade.
        $enabled = $this->enabledSubjectIds($grade);

        return QuizQuestion::withoutGlobalScope('tenant')
            ->whereNull('tenant_id')
            ->whereIn('status', ['draft', 'review', 'published'])
            ->when($grade, fn ($query) => $query->where('class_id', $grade))
            ->select('subject_id')
            ->distinct()
            ->orderBy('subject_id')
            ->get()
            ->map(fn ($row) => (int) $row->subject_id)
            // core is always available; optional/local only if the school enabled it
            ->filter(fn ($id) => $this->categoryOf($id) === 'core' || $enabled->contains($id))
            ->values()
            ->map(fn ($id) => (object) [
                'id'         => $id,
                'subject_id' => $id,
                'name'       => $this->label($id),
                'code'       => $this->code($id),
                'category'   => $this->categoryOf($id),
            ]);
    }

    /** OPTIONAL subjects this school offers for the grade — the choices a student can tick. */
    public function selectableOptionals(?int $grade = null): Collection
    {
        return $this->options($grade)->filter(fn ($subject) => $subject->category === 'optional')->values();
    }

    /** The optional subject ids a student has personally selected. */
    public function studentOptionalIds(User $student): Collection
    {
        if (! Schema::hasTable('student_quiz_subjects')) {
            return collect();
        }

        return StudentQuizSubject::where('student_id', $student->id)
            ->pluck('subject_id')->map(fn ($id) => (int) $id)->values();
    }

    /** Subjects to show a STUDENT: core + local + only the optionals they chose. */
    public function optionsForStudent(User $student, ?int $grade = null): Collection
    {
        $chosen = $this->studentOptionalIds($student);

        return $this->options($grade)
            ->filter(fn ($subject) => $subject->category !== 'optional' || $chosen->contains($subject->id))
            ->values();
    }

    /** Subject ids a student's quiz should draw from when "All subjects" is picked. */
    public function studentSubjectIds(User $student, ?int $grade = null): Collection
    {
        return $this->optionsForStudent($student, $grade)->pluck('id')->map(fn ($id) => (int) $id)->values();
    }

    /** Subject ids (with master-bank questions) for a grade, grouped by category — for the admin setup UI. */
    public function availableByCategory(?int $grade = null): array
    {
        if (! Schema::hasTable('quiz_questions')) {
            return ['core' => [], 'optional' => [], 'local' => []];
        }

        $rows = QuizQuestion::withoutGlobalScope('tenant')
            ->whereNull('tenant_id')
            ->whereIn('status', ['draft', 'review', 'published'])
            ->when($grade, fn ($q) => $q->where('class_id', $grade))
            ->select('subject_id')->distinct()->get();

        $out = ['core' => [], 'optional' => [], 'local' => []];
        foreach ($rows as $row) {
            $id = (int) $row->subject_id;
            $out[$this->categoryOf($id)][] = (object) ['id' => $id, 'name' => $this->label($id)];
        }
        foreach ($out as &$list) {
            usort($list, fn ($a, $b) => strcmp($a->name, $b->name));
        }

        return $out;
    }

    /** Optional/local subject ids the current school has enabled for a grade. */
    public function enabledSubjectIds(?int $grade = null): Collection
    {
        if (! $grade || ! Schema::hasTable('school_quiz_subjects')) {
            return collect();
        }

        return SchoolQuizSubject::where('grade', $grade)->pluck('subject_id')->map(fn ($i) => (int) $i);
    }

    public function label(?int $subjectId): string
    {
        if (! $subjectId) {
            return 'All subjects';
        }

        return $this->fallbackNames[$subjectId]
            ?? $this->inferName($subjectId)
            ?? 'Subject ' . $subjectId;
    }

    public function code(?int $subjectId): ?string
    {
        $label = $this->label($subjectId);

        if (! $subjectId || str_starts_with($label, 'Subject ')) {
            return null;
        }

        return Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $label) ?: '', 0, 5));
    }

    public function decorateRows(iterable $rows): iterable
    {
        foreach ($rows as $row) {
            if (isset($row->subject_id)) {
                $row->subject_name = $this->label((int) $row->subject_id);
            }
        }

        return $rows;
    }

    private function inferName(int $subjectId): ?string
    {
        if (array_key_exists($subjectId, $this->inferredNames)) {
            return $this->inferredNames[$subjectId];
        }

        if (! Schema::hasTable('quiz_chapters')) {
            return $this->inferredNames[$subjectId] = null;
        }

        $prefix = QuizChapter::withoutGlobalScope('tenant')
            ->where('subject_id', $subjectId)
            ->where('name', 'like', '% - %')
            ->pluck('name')
            ->map(fn ($name) => trim(Str::before((string) $name, ' - ')))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->first();

        return $this->inferredNames[$subjectId] = $prefix ?: null;
    }
}
