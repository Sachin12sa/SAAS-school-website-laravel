<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizChapter;
use App\Models\Quiz\QuizQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class QuizSubjectCatalogService
{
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

        return QuizQuestion::withoutGlobalScope('tenant')
            ->whereNull('tenant_id')
            ->whereIn('status', ['draft', 'review', 'published'])
            ->when($grade, fn ($query) => $query->where('class_id', $grade))
            ->select('subject_id')
            ->distinct()
            ->orderBy('subject_id')
            ->get()
            ->map(fn ($row) => (object) [
                'id' => (int) $row->subject_id,
                'subject_id' => (int) $row->subject_id,
                'name' => $this->label((int) $row->subject_id),
                'code' => $this->code((int) $row->subject_id),
            ]);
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
