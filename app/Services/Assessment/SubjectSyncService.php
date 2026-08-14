<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentSubject;
use App\Models\ClassSubjectModel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pull an assessment's subjects from the classes it covers.
 *
 * The school already records which subjects each class studies, and what each
 * is marked out of. V2 asked for all of it again, one subject at a time: ten
 * classes of eight subjects meant eighty manual additions per exam, where V1
 * asked for none because it read `class_subjects`.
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
     * @return Collection<int,object>  rows from mySubject(), keyed by subject_id
     */
    public function available(Assessment $assessment): Collection
    {
        $existing = AssessmentSubject::where('assessment_id', $assessment->id)
            ->pluck('subject_id')
            ->all();

        return $this->fromScopes($assessment)
            ->reject(fn ($row) => in_array((int) $row->subject_id, $existing, true))
            ->values();
    }

    /**
     * Add every subject the assessment's classes study.
     *
     * Idempotent: subjects already present are skipped, so pressing twice — or
     * adding a second class later — never duplicates.
     *
     * @return array{added:int, skipped:int, conflicts:array<int,string>}
     */
    public function sync(Assessment $assessment): array
    {
        $rows = $this->fromScopes($assessment);

        $existing = AssessmentSubject::where('assessment_id', $assessment->id)
            ->pluck('subject_id')
            ->all();

        $added = 0;
        $skipped = 0;

        // The assessment's own scheme wins over the class/subject marks, the
        // same precedence the manual add uses and the same V1 had: a uniform
        // assessment is configured once, not per subject.
        $scheme = $assessment->defaultMarkScheme();

        DB::transaction(function () use ($rows, $assessment, $existing, $scheme, &$added, &$skipped) {
            $order = (int) AssessmentSubject::where('assessment_id', $assessment->id)->max('sort_order');

            foreach ($rows as $row) {
                if (in_array((int) $row->subject_id, $existing, true)) {
                    $skipped++;
                    continue;
                }

                // A default scheme replaces the subject's marks WHOLESALE. Merging
                // field by field would let "this test is out of 25 theory" quietly
                // keep the subject master's 25 practical and total 50 — the exact
                // opposite of what the school asked for.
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
                    'subject_id'    => (int) $row->subject_id,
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

                $existing[] = (int) $row->subject_id;
                $added++;
            }
        });

        return ['added' => $added, 'skipped' => $skipped, 'conflicts' => $this->conflicts($rows)];
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * The union of every scoped class's subjects.
     *
     * Two classes sharing a subject yield one row — an assessment carries one
     * mark scheme per subject. Where they genuinely disagree, conflicts() says
     * so rather than silently picking one.
     *
     * @return Collection<int,object>
     */
    private function fromScopes(Assessment $assessment): Collection
    {
        $rows = collect();

        foreach ($assessment->scopes as $scope) {
            foreach (ClassSubjectModel::mySubject($scope->class_id, $scope->section_id) as $row) {
                $rows->push($row);
            }
        }

        return $rows->unique('subject_id')->values();
    }

    /**
     * Subjects whose full marks differ between the assessment's classes.
     *
     * Surfaced, never resolved: silently taking one class's number would make
     * a result that nobody can explain, and "class 10 Maths is out of 100 but
     * class 5 is out of 50" is a real thing schools do.
     *
     * @param  Collection<int,object>  $chosen
     * @return array<int,string>
     */
    private function conflicts(Collection $chosen): array
    {
        $all = collect();

        foreach ($chosen as $row) {
            $all->push($row);
        }

        return $all
            ->groupBy('subject_id')
            ->filter(fn (Collection $g) => $g->pluck('theory_full_marks')->unique()->count() > 1)
            ->map(fn (Collection $g) => sprintf(
                '"%s" is marked differently in different classes — check its full marks.',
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
