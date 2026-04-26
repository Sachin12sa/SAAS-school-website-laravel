<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * TeacherScopeService — Option C
 *
 * Class Teacher  (assign_class_teachers) → assigned to a whole section
 *                                        → sees ALL students in it.
 *
 * Subject Teacher (class_subject_timetables) → teaches a subject in a section
 *                                            → sees students in that section.
 *
 * Usage:
 *   $scope = auth()->user()->teacherScope();
 *   $scope->assignedSectionIds()    → int[]
 *   $scope->assignedClassIds()      → int[]
 *   $scope->assignedStudentIds()    → int[]
 *   $scope->canAccessStudent($id)   → bool
 */
class TeacherScopeService
{
    protected User $user;
    protected ?Collection $classTeacherSections  = null;
    protected ?Collection $timetableSections      = null;

    public function for(User $user): static
    {
        $this->user                 = $user;
        $this->classTeacherSections = null;
        $this->timetableSections    = null;
        return $this;
    }

    // ── A) Class-teacher sections (full section access) ───────────────
    protected function classTeacherSections(): Collection
    {
        if ($this->classTeacherSections !== null) {
            return $this->classTeacherSections;
        }

        $this->classTeacherSections = DB::table('assign_class_teachers')
            ->where('teacher_id', $this->user->id)
            ->where('is_delete', 0)
            ->where('status', 0)
            ->where(function ($q) {
                $q->where('tenant_id', tenant('id'))
                  ->orWhereNull('tenant_id'); // legacy rows without tenant_id
            })
            ->select('class_id', 'section_id')
            ->distinct()
            ->get();

        return $this->classTeacherSections;
    }

    // ── B) Timetable sections (subject-teacher access) ────────────────
    protected function timetableSections(): Collection
    {
        if ($this->timetableSections !== null) {
            return $this->timetableSections;
        }

        $this->timetableSections = DB::table('class_subject_timetables')
            ->where('teacher_id', $this->user->id)
            ->where('tenant_id', tenant('id'))
            ->whereNull('is_break') // skip break slots — or ->where('is_break', false)
            ->select('class_id', 'section_id')
            ->distinct()
            ->get();

        return $this->timetableSections;
    }

    // ── Union (A + B, deduplicated) ───────────────────────────────────
    protected function allSections(): Collection
    {
        return $this->classTeacherSections()
            ->concat($this->timetableSections())
            ->unique(fn($r) => $r->class_id . '-' . ($r->section_id ?? 'null'));
    }

    // ── Public API ────────────────────────────────────────────────────

    public function assignedSectionIds(): array
    {
        return $this->allSections()
            ->pluck('section_id')
            ->filter()        // remove nulls
            ->unique()
            ->values()
            ->toArray();
    }

    public function assignedClassIds(): array
    {
        return $this->allSections()
            ->pluck('class_id')
            ->unique()
            ->values()
            ->toArray();
    }

    public function assignedStudentIds(): array
    {
        $sectionIds = $this->assignedSectionIds();
        $classIds   = $this->assignedClassIds();

        if (empty($sectionIds) && empty($classIds)) {
            return [];
        }

        return User::where('user_type', 3)
            ->where('is_delete', 0)
            ->where(function ($q) use ($sectionIds, $classIds) {
                if ($sectionIds) {
                    $q->orWhereIn('section_id', $sectionIds);
                }
                // Students in classes with no sections configured
                if ($classIds) {
                    $q->orWhere(function ($q2) use ($classIds) {
                        $q2->whereIn('class_id', $classIds)
                           ->whereNull('section_id');
                    });
                }
            })
            ->pluck('id')
            ->toArray();
    }

    public function canAccessStudent(int $studentId): bool
    {
        return in_array($studentId, $this->assignedStudentIds());
    }

    public function isClassTeacher(): bool
    {
        return $this->classTeacherSections()->isNotEmpty();
    }
}
