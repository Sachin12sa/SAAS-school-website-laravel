<?php

namespace App\Services\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use Illuminate\Support\Collection;

/**
 * What is probably wrong with this exam's marks, before anybody publishes them.
 *
 * The module already refuses the impossible — a mark over the maximum, an
 * absence carrying a number. What it could not do is notice the *suspicious*:
 * a whole column pasted with the same value, a subject nobody passed because
 * its maximum was typed as 50 instead of 100, a 45 entered as 54, a teacher
 * recording absences as zeros. None of those break a rule. All of them produce
 * a wrong report card.
 *
 * The distinction that shapes this class: these are QUESTIONS, not errors.
 * Every finding here can legitimately be the truth — a genuinely uniform class,
 * a genuinely hard paper — so nothing is ever blocked or corrected. They are
 * ranked by how much a person should look, and the wording asks rather than
 * accuses.
 *
 * Timing is the point. After publication a wrong mark costs the full correction
 * workflow: a request, a review, a recalculation and a re-issued result. Before
 * it, it costs retyping one number.
 */
class DataQualityService
{
    /** Below this a "pattern" is just a small class, not a signal. */
    private const MIN_SAMPLE = 5;

    /** How far from a student's own average is worth asking about, in marks. */
    private const OUTLIER_GAP_PERCENT = 40;

    /**
     * @return array{checks:Collection, entered:int, expected:int, worst:?string}
     */
    public function inspect(Assessment $assessment): array
    {
        $subjects = $assessment->subjects()->with(['components', 'subject:id,name'])->get();
        $students = $assessment->enrolledStudents();

        // Every entry once. A check that costs a query per subject would make
        // the screen that finds problems the slowest one in the module.
        $entries = AssessmentEntry::where('assessment_id', $assessment->id)
            ->get(['assessment_subject_id', 'assessment_component_id', 'student_id', 'obtained', 'status'])
            ->groupBy('assessment_subject_id');

        $checks = collect();

        foreach ($subjects as $subject) {
            $rows = $entries[$subject->id] ?? collect();
            $name = $subject->subject->name ?? ('Subject #'.$subject->subject_id);
            $max  = $subject->effectiveFullMarks();

            $checks = $checks
                ->concat($this->structuralChecks($subject, $name, $max))
                ->concat($this->patternChecks($rows, $name, $max, $students->count()));
        }

        $checks = $checks->concat($this->outlierChecks($subjects, $entries));

        $expected = $students->count() * $subjects->count();
        $entered  = $entries->flatten()
            ->filter(fn ($e) => $e->status !== EntryStatus::NotEntered)
            ->count();

        return [
            'checks'   => $checks->sortByDesc(fn ($c) => $c['weight'])->values(),
            'entered'  => $entered,
            'expected' => $expected,
            'worst'    => $checks->sortByDesc(fn ($c) => $c['weight'])->first()['severity'] ?? null,
        ];
    }

    // ── Structure: the setup itself, before any mark is read ─────────────────

    /** @return Collection<int,array<string,mixed>> */
    private function structuralChecks($subject, string $name, float $max): Collection
    {
        $out = collect();

        if ($subject->components->isNotEmpty()) {
            $sum = (float) $subject->components->sum('full_marks');

            // The single most consequential silent fault: a marksheet whose
            // parts do not add up to its own total, so every percentage on it
            // is computed against the wrong denominator.
            if (abs($sum - (float) $subject->full_marks) > 0.01) {
                $out->push($this->check(
                    'high', 90, $name,
                    'Its parts add up to '.$this->n($sum).' but the subject is set to '.$this->n((float) $subject->full_marks).'.',
                    'Every percentage for this subject is worked out against the subject total, so it will not match the marks people actually entered.'
                ));
            }
        }

        if ($max <= 0) {
            $out->push($this->check(
                'high', 95, $name,
                'It is marked out of nothing.',
                'A subject with no maximum cannot produce a percentage or a grade.'
            ));
        }

        return $out;
    }

    // ── Patterns: what the marks themselves look like ────────────────────────

    /** @return Collection<int,array<string,mixed>> */
    private function patternChecks(Collection $rows, string $name, float $max, int $roll): Collection
    {
        $out = collect();

        $scored = $rows->filter(fn ($e) => $e->status === EntryStatus::Entered && $e->obtained !== null);

        if ($scored->count() < self::MIN_SAMPLE) {
            return $out;    // too few to say anything about
        }

        $values = $scored->pluck('obtained')->map(fn ($v) => (float) $v);

        // Every mark identical. Occasionally real for a short quiz; far more
        // often a column filled by dragging one value down a spreadsheet.
        if ($values->unique()->count() === 1) {
            $out->push($this->check(
                'high', 85, $name,
                'Every one of the '.$scored->count().' marks entered is exactly '.$this->n($values->first()).'.',
                'That happens when a value is copied down a column by mistake. Worth a glance at the script pile.'
            ));
        }

        // A pile of exact zeros is how "absent" gets recorded by someone who
        // did not know there was a status for it — the one mistake this whole
        // module is built to prevent, and the arithmetic cannot tell.
        $zeros = $values->filter(fn ($v) => $v == 0.0)->count();
        if ($zeros >= self::MIN_SAMPLE && $zeros / $values->count() > 0.15) {
            $out->push($this->check(
                'high', 80, $name,
                $zeros.' students are recorded with exactly 0.',
                'If any of them were absent, use the status column instead — a zero counts against their average and their rank, an absence does not.'
            ));
        }

        // Nobody passed, or everybody did, on a big enough group to mean
        // something. Usually the maximum was typed wrong.
        $passMark = $max * 0.35;
        $passed   = $values->filter(fn ($v) => $v >= $passMark)->count();

        if ($values->count() >= self::MIN_SAMPLE && $passed === 0) {
            $out->push($this->check(
                'medium', 60, $name,
                'No student reached 35% of '.$this->n($max).'.',
                'Sometimes a genuinely hard paper. More often the subject is marked out of the wrong total.'
            ));
        }

        // Marks above the maximum cannot be entered, so a cluster at the very
        // top means the maximum is probably lower than the paper was.
        $atCeiling = $values->filter(fn ($v) => $max > 0 && $v >= $max)->count();
        if ($atCeiling >= self::MIN_SAMPLE && $atCeiling / $values->count() > 0.25) {
            $out->push($this->check(
                'medium', 55, $name,
                $atCeiling.' students scored the full '.$this->n($max).'.',
                'A quarter of a class on full marks usually means the paper was out of more than the subject says.'
            ));
        }

        // Entry that has stopped part-way is not a fault, but it IS the thing
        // that most often gets published by accident.
        $missing = $roll - $scored->pluck('student_id')->unique()->count();
        if ($roll > 0 && $missing > 0) {
            $out->push($this->check(
                'medium', 50 + min(20, $missing), $name,
                $missing.' of '.$roll.' students have no mark yet.',
                'They will be treated as incomplete, not as zero — but a result published now would be missing them.'
            ));
        }

        return $out;
    }

    // ── Outliers: one student against their own record ───────────────────────

    /**
     * A mark far below a student's own average in every other subject.
     *
     * This is the transposition check — 45 typed as 54, 78 as 7.8 — and it only
     * works per student, because a class average says nothing about a child who
     * is consistently strong or consistently struggling.
     *
     * @return Collection<int,array<string,mixed>>
     */
    private function outlierChecks(Collection $subjects, Collection $entries): Collection
    {
        $maxBySubject = $subjects->mapWithKeys(fn ($s) => [$s->id => $s->effectiveFullMarks()]);
        $nameBySubject = $subjects->mapWithKeys(fn ($s) => [
            $s->id => $s->subject->name ?? ('Subject #'.$s->subject_id),
        ]);

        // Percentages, per student, across subjects.
        $byStudent = [];

        foreach ($entries as $subjectId => $rows) {
            $max = (float) ($maxBySubject[$subjectId] ?? 0);
            if ($max <= 0) {
                continue;
            }

            foreach ($rows->groupBy('student_id') as $studentId => $studentRows) {
                $scored = $studentRows->filter(fn ($e) => $e->status === EntryStatus::Entered && $e->obtained !== null);
                if ($scored->isEmpty()) {
                    continue;
                }

                $byStudent[$studentId][$subjectId] = ((float) $scored->sum('obtained') / $max) * 100;
            }
        }

        $out = collect();

        foreach ($byStudent as $studentId => $percents) {
            // Needs enough other subjects to have an opinion about what is
            // normal for this student.
            if (count($percents) < 3) {
                continue;
            }

            $mean = array_sum($percents) / count($percents);

            foreach ($percents as $subjectId => $percent) {
                if ($mean - $percent < self::OUTLIER_GAP_PERCENT) {
                    continue;
                }

                $out->push($this->check(
                    'low', 30,
                    $nameBySubject[$subjectId] ?? 'Subject',
                    'One student scored '.$this->n($percent).'% here against '.$this->n($mean).'% across their other subjects.',
                    'Sometimes a subject a child genuinely struggles with. Sometimes two digits the wrong way round.',
                    $studentId
                ));
            }
        }

        // A screen listing forty of these is a screen nobody reads.
        return $out->sortBy(fn ($c) => $c['detail'])->take(10);
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /** @return array<string,mixed> */
    private function check(string $severity, int $weight, string $subject, string $detail, string $why, ?int $studentId = null): array
    {
        return [
            'severity'   => $severity,
            'weight'     => $weight,
            'subject'    => $subject,
            'detail'     => $detail,
            'why'        => $why,
            'student_id' => $studentId,
        ];
    }

    private function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2), '0'), '.');
    }
}
