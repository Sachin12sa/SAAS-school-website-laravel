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

    /**
     * Subjects this teacher actually teaches, optionally within one class.
     *
     * Subject-level teaching assignment lives on the timetable
     * (`class_subject_timetables.teacher_id`), not on `assign_class_teachers`,
     * which is class/section level only. Mark entry needs the finer one: a
     * teacher should not be able to enter marks for a paper they do not teach.
     *
     * @return array<int,int>
     */
    public function assignedSubjectIds(?int $classId = null): array
    {
        return DB::table('class_subject_timetables')
            ->where('teacher_id', $this->user->id)
            ->where('tenant_id', tenant('id'))
            // NOT whereNull(): `is_break` is `boolean default(false)`, so a real
            // slot stores 0, never NULL. timetableSections() above still uses
            // whereNull and therefore matches nothing — a pre-existing defect
            // that silently gives subject teachers no section scope at all.
            // Fixing that widens access across attendance, students and chat,
            // so it is deliberately left alone here and reported separately.
            ->where('is_break', false)
            ->when($classId !== null, fn ($q) => $q->where('class_id', $classId))
            ->whereNotNull('subject_id')
            ->distinct()
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Is this teacher the class teacher of the given class (any section, or the
     * exact section when one is given)?
     *
     * A class teacher enters marks for every subject of their own class — the
     * usual arrangement in a Nepali school, where one teacher collects the
     * whole class's results.
     */
    public function isClassTeacherOf(int $classId, ?int $sectionId = null): bool
    {
        return $this->classTeacherSections()->contains(
            fn ($row) => (int) $row->class_id === $classId
                && ($sectionId === null
                    || $row->section_id === null
                    || (int) $row->section_id === $sectionId)
        );
    }
}
