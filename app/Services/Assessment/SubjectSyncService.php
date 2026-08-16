<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentSubject;
use App\Models\ClassSubjectModel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * An exam's subjects come from the classes it covers. Nobody types them.
 *
 * The school already records which subjects each class studies, and what each
 * is marked out of, in `class_subjects`. Asking an exam officer for all of it
 * again — ten classes of eight subjects is eighty manual rows per exam, each
 * one a chance to get the full marks wrong — is work the system should not
 * create.
 *
 * **One row per (class, subject), not per subject.** Class 10 studies
 * Accountancy and Class 11 studies Physics; they are different rows, get
 * different exam dates, and can be marked out of different totals. Collapsing
 * them into one row per subject is what made the old version force a single
 * subject list and a single sitting onto every class in the exam.
 *
 * `ClassSubjectModel::mySubject()` is the source of truth on purpose. It
 * already resolves the awkward part — a school may hold per-class marks in
 * `class_subjects.subject_marks_type` (JSON), or fall back to the subject
 * master — and re-implementing that choice here is how the exam module and the
 * rest of the system would drift apart on what "class 5 Maths is out of" means.
 */
class SubjectSyncService
{
    /**
     * Subjects available from this assessment's classes that are not on it yet.
     *
     * @return Collection<int,object>
     */
    public function available(Assessment $assessment): Collection
    {
        // Nothing is "available" for a type that cannot use subjects at all.
        if ($assessment->type->usesSourceAssessments()) {
            return collect();
        }

        $existing = $this->existingKeys($assessment);

        return $this->fromScopes($assessment)
            ->reject(fn ($row) => $this->covered($existing, $row->class_id, $row->subject_id, $row->program_level_id ?? null))
            ->values();
    }

    /**
     * Add every subject each of the assessment's classes studies.
     *
     * Idempotent: a (class, subject) already present is skipped, so running it
     * twice — or adding a second class later — never duplicates.
     *
     * @return array{added:int, skipped:int, conflicts:array<int,string>}
     */
    public function sync(Assessment $assessment): array
    {
        // A combined assessment folds other assessments' RESULTS. It reads no
        // marks of its own, so subjects on it are decoration that cannot
        // affect anything — and worse than decoration, because the module then
        // offers a marks grid for them and quietly ignores everything typed in.
        //
        // Auto-sync (Phase F) put 11 subjects on a combined assessment in the
        // live database for exactly this reason, and a teacher entered 11 marks
        // into them that could never count.
        if ($assessment->type->usesSourceAssessments()) {
            return ['added' => 0, 'skipped' => 0, 'conflicts' => []];
        }

        $rows     = $this->fromScopes($assessment);
        $existing = $this->existingKeys($assessment);

        $added = 0;
        $skipped = 0;

        // The assessment's own scheme wins over the class/subject marks, the
        // same precedence the manual add uses and the same V1 had: a uniform
        // assessment ("every paper is out of 25") is configured once, not per
        // subject.
        $scheme = $assessment->defaultMarkScheme();

        DB::transaction(function () use ($rows, $assessment, &$existing, $scheme, &$added, &$skipped) {
            $order = (int) AssessmentSubject::where('assessment_id', $assessment->id)->max('sort_order');

            foreach ($rows as $row) {
                if ($this->covered($existing, $row->class_id, $row->subject_id, $row->program_level_id ?? null)) {
                    $skipped++;
                    continue;
                }

                // A default scheme replaces the subject's marks WHOLESALE.
                // Merging field by field would let "this test is out of 25
                // theory" quietly keep the subject master's 25 practical and
                // total 50 — the opposite of what the school asked for.
                if ($scheme !== null) {
                    $theoryFull    = $scheme['theory_full'];
                    $practicalFull = $scheme['practical_full'];
                    $theoryPass    = $scheme['theory_pass'];
                    $practicalPass = $scheme['practical_pass'];
                } else {
                    $theoryFull    = $this->num($row->theory_full_marks);
                    $practicalFull = $this->num($row->practical_full_marks);
                    $theoryPass    = $this->num($row->theory_pass_marks);
                    $practicalPass = $this->num($row->practical_pass_marks);
                }

                $full = ($theoryFull ?? 0) + ($practicalFull ?? 0);
                $pass = ($theoryPass ?? 0) + ($practicalPass ?? 0);
                $credits = ($this->num($row->theory_credit_hour) ?? 0)
                         + ($this->num($row->practical_credit_hour) ?? 0);

                $subject = AssessmentSubject::create([
                    'assessment_id' => $assessment->id,
                    'class_id'         => $row->class_id !== null ? (int) $row->class_id : null,
                    'program_level_id' => isset($row->program_level_id) ? (int) $row->program_level_id : null,
                    'subject_id'       => (int) $row->subject_id,
                    // A subject with no marks recorded anywhere falls back to
                    // 100 — but only then, and the screen shows the number so
                    // it can be corrected rather than discovered at results time.
                    'full_marks'    => $full > 0 ? $full : 100,
                    'pass_marks'    => $pass > 0 ? $pass : null,
                    'credit_hours'  => $credits > 0 ? $credits : ($this->num($row->credit_hour)),
                    // "Do not calculate in result" is already recorded on the
                    // subject; carry it rather than asking the school twice.
                    'counts_toward_total' => (bool) ($row->calculate_marks ?? 1),
                    'counts_toward_gpa'   => (bool) ($row->calculate_marks ?? 1),
                    'counts_toward_rank'  => (bool) ($row->calculate_marks ?? 1),
                    'sort_order'    => ++$order,
                ]);

                // No practical marks means no practical column, exactly as when
                // a subject is added by hand.
                $this->component($subject->id, 'Theory', 'theory', $theoryFull, $theoryPass, 1);
                $this->component($subject->id, 'Practical', 'practical', $practicalFull, $practicalPass, 2);

                $existing[] = $this->key($row->class_id, $row->subject_id, $row->program_level_id ?? null);
                $added++;
            }
        });

        return ['added' => $added, 'skipped' => $skipped, 'conflicts' => $this->conflicts($rows)];
    }

    /**
     * Throw away what is on the exam and take it from the classes again.
     *
     * The escape hatch for an exam built before subjects were keyed by class,
     * or one whose class subject lists have since been corrected. Without it
     * the only fix is to delete the assessment and start over.
     *
     * Subjects with marks already entered are never touched — they are counted
     * and reported instead. A rebuild is a convenience; losing entered marks to
     * one is not a trade anybody would accept.
     *
     * @return array{added:int, removed:int, kept:array<int,string>}
     */
    public function rebuild(Assessment $assessment): array
    {
        $removed = 0;
        $kept    = [];

        DB::transaction(function () use ($assessment, &$removed, &$kept) {
            $current = AssessmentSubject::where('assessment_id', $assessment->id)
                ->with('subject:id,name')
                ->get();

            foreach ($current as $subject) {
                if (\App\Models\Assessment\AssessmentEntry::where('assessment_subject_id', $subject->id)->exists()) {
                    $kept[] = sprintf(
                        '"%s" already has marks entered, so it was left as it is.',
                        $subject->subject->name ?? ('Subject #'.$subject->subject_id)
                    );
                    continue;
                }

                $subject->delete();
                $removed++;
            }
        });

        $synced = $this->sync($assessment->fresh('scopes'));

        return ['added' => $synced['added'], 'removed' => $removed, 'kept' => $kept];
    }

    /**
     * Remove subjects whose class is no longer on the exam.
     *
     * Dropping a class from an assessment must not leave its papers behind for
     * a teacher to enter marks into. Only untouched subjects go: one that
     * already has marks is left alone and reported, because deleting entered
     * marks to tidy a subject list is never the right trade.
     *
     * @return array{removed:int, kept:array<int,string>}
     */
    public function prune(Assessment $assessment): array
    {
        $scopes   = $assessment->scopes()->get();
        $classIds = $scopes->pluck('class_id')->filter()->map(fn ($id) => (int) $id)->all();
        $levelIds = $scopes->pluck('program_level_id')->filter()->map(fn ($id) => (int) $id)->all();

        $orphans = AssessmentSubject::where('assessment_id', $assessment->id)
            ->where(fn ($q) => $q
                ->where(fn ($k) => $k->whereNotNull('class_id')->whereNotIn('class_id', $classIds ?: [0]))
                ->orWhere(fn ($l) => $l->whereNotNull('program_level_id')->whereNotIn('program_level_id', $levelIds ?: [0])))
            ->with('subject:id,name')
            ->get();

        $removed = 0;
        $kept    = [];

        foreach ($orphans as $subject) {
            if (\App\Models\Assessment\AssessmentEntry::where('assessment_subject_id', $subject->id)->exists()) {
                $kept[] = sprintf(
                    '"%s" still has marks entered, so it was left on the exam.',
                    $subject->subject->name ?? ('Subject #'.$subject->subject_id)
                );
                continue;
            }

            $subject->delete();
            $removed++;
        }

        return ['removed' => $removed, 'kept' => $kept];
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * Every (class, subject) pair the assessment's classes study.
     *
     * Two classes sharing a subject yield TWO rows, one per class — that is the
     * point. Each gets its own marks, its own sitting and its own grid.
     *
     * @return Collection<int,object>
     */
    private function fromScopes(Assessment $assessment): Collection
    {
        $rows = collect();

        foreach ($assessment->scopes as $scope) {
            $found = $scope->program_level_id
                ? $this->subjectsOfLevel((int) $scope->program_level_id)
                : $this->subjectsOfClass((int) $scope->class_id, $scope->section_id);

            foreach ($found as $row) {
                $rows->push($row);
            }
        }

        // One row per (scope, subject): a class whose sections each list the
        // same subject must not put it on the exam twice.
        return $rows->unique(fn ($row) => $this->key($row->class_id, $row->subject_id, $row->program_level_id ?? null))->values();
    }

    /**
     * The subjects a higher-education level teaches.
     *
     * Simpler than the school side because higher education has no per-class
     * override table: a subject belongs to a level directly, and its marks come
     * from the subject master. Shaped to match mySubject()'s rows so the caller
     * cannot tell the two apart.
     *
     * @return Collection<int,object>
     */
    private function subjectsOfLevel(int $levelId): Collection
    {
        return \App\Models\Subject::where('program_level_id', $levelId)
            ->where('is_delete', 0)
            ->where('status', 0)          // 0 is ACTIVE here, as everywhere else
            ->orderBy('name')
            ->get()
            ->map(fn ($subject) => (object) [
                'subject_id'            => $subject->id,
                'class_id'              => null,
                'program_level_id'      => $levelId,
                'subject_name'          => $subject->name,
                'theory_full_marks'     => $subject->theory_full_marks,
                'theory_pass_marks'     => $subject->theory_pass_marks,
                'practical_full_marks'  => $subject->practical_full_marks,
                'practical_pass_marks'  => $subject->practical_pass_marks,
                'theory_credit_hour'    => $subject->theory_credit_hour,
                'practical_credit_hour' => $subject->practical_credit_hour,
                'credit_hour'           => $subject->credit_hour,
                'calculate_marks'       => $subject->calculate_marks,
            ]);
    }

    /**
     * The subjects a class studies, for one section or for all of them.
     *
     * mySubject($class, null) means "rows with no section" — which for a school
     * that assigns every subject to a section returns NOTHING. An assessment
     * scoped to a whole class would then silently come out with no subjects at
     * all, which is how an exam ends up with nothing to enter marks against.
     *
     * So a scope without a section asks each of the class's sections in turn
     * and takes the union: "the whole class" means every section of it.
     *
     * @return Collection<int,object>
     */
    private function subjectsOfClass(int $classId, ?int $sectionId): Collection
    {
        if ($sectionId) {
            return collect(ClassSubjectModel::mySubject($classId, $sectionId));
        }

        $sections = ClassSubjectModel::where('class_id', $classId)
            ->where('is_delete', 0)
            ->whereNotNull('section_id')
            ->distinct()
            ->pluck('section_id');

        // No sectioned rows at all — the plain lookup is already correct.
        if ($sections->isEmpty()) {
            return collect(ClassSubjectModel::mySubject($classId, null));
        }

        $rows = collect(ClassSubjectModel::mySubject($classId, null));

        foreach ($sections as $section) {
            foreach (ClassSubjectModel::mySubject($classId, (int) $section) as $row) {
                $rows->push($row);
            }
        }

        return $rows->unique('subject_id')->values();
    }

    /**
     * What the exam already covers, as (class:subject) keys.
     *
     * A row with no class is "every class on this exam" — a subject added by
     * hand, or one from before subjects were keyed by class. It contributes the
     * wildcard key `*:subject` so the sync does not add a per-class copy
     * alongside it and show the subject twice.
     *
     * @return array<int,string>
     */
    private function existingKeys(Assessment $assessment): array
    {
        return AssessmentSubject::where('assessment_id', $assessment->id)
            ->get(['class_id', 'program_level_id', 'subject_id'])
            ->flatMap(fn ($row) => ($row->class_id === null && $row->program_level_id === null)
                ? [$this->wildcard($row->subject_id)]
                : [$this->key($row->class_id, $row->subject_id, $row->program_level_id)])
            ->all();
    }

    /** True when this (class, subject) is already on the exam, either way. */
    private function covered(array $existing, mixed $classId, mixed $subjectId, mixed $levelId = null): bool
    {
        return in_array($this->key($classId, $subjectId, $levelId), $existing, true)
            || in_array($this->wildcard($subjectId), $existing, true);
    }

    private function wildcard(mixed $subjectId): string
    {
        return '*:'.((int) $subjectId);
    }

    private function key(mixed $classId, mixed $subjectId, mixed $levelId = null): string
    {
        return ((int) $classId).':'.((int) $levelId).':'.((int) $subjectId);
    }

    /**
     * Subjects marked differently in different classes.
     *
     * Now purely informational. Each class keeps its own row with its own
     * marks, so nothing has to be resolved — but "class 10 Maths is out of 100
     * and class 5 is out of 50" is worth saying out loud, because it is
     * sometimes a deliberate policy and sometimes a typo.
     *
     * @param  Collection<int,object>  $chosen
     * @return array<int,string>
     */
    private function conflicts(Collection $chosen): array
    {
        return $chosen
            ->groupBy('subject_id')
            ->filter(fn (Collection $g) => $g->pluck('theory_full_marks')->unique()->count() > 1)
            ->map(fn (Collection $g) => sprintf(
                '"%s" is marked out of different totals in different classes — each class keeps its own.',
                $g->first()->subject_name ?? 'Subject'
            ))
            ->values()
            ->all();
    }

    private function num(mixed $value): ?float
    {
        return ($value === null || $value === '' || (float) $value <= 0) ? null : (float) $value;
    }

    private function component(int $subjectId, string $name, string $type, ?float $full, ?float $pass, int $order): void
    {
        if ($full === null) {
            return;
        }

        AssessmentComponent::create([
            'assessment_subject_id' => $subjectId,
            'name'                  => $name,
            'component_type'        => $type,
            'full_marks'            => $full,
            'pass_marks'            => $pass,
            'sort_order'            => $order,
        ]);
    }
}
