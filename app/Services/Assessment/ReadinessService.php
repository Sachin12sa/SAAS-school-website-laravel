<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSource;
use App\Models\Cas\LearningOutcome;

/**
 * What this assessment still needs before it can produce a result.
 *
 * Two strengths of finding, deliberately separated:
 *
 *   **hard**  calculating would genuinely produce nothing. The governance
 *             guard refuses on these.
 *   **soft**  the setup looks wrong and the screen should say so, but the
 *             engine can still run. Guidance, never a refusal.
 *
 * The distinction matters because the engine derives students from ENTRIES,
 * not from the class scope — scope only decides whom the entry grid offers. An
 * assessment with marks entered but no class attached is unusual, and worth
 * flagging, but it calculates correctly and blocking it would be wrong.
 *
 * The type is a *driver*, not a label — it decides what configuration is
 * required. But until now nothing said so out loud: you could pick "Combined"
 * and the screen never asked what to combine, or press Calculate on an
 * assessment with no classes and no subjects and get status "Calculated" with
 * zero results, which then verified, approved and published perfectly happily.
 *
 * This service is the single answer to "is it ready, and if not, why not?".
 * The detail screen renders it as a checklist and the governance guard refuses
 * on it, so the screen and the rule can never disagree — a checklist that said
 * "ready" while Calculate refused would be worse than no checklist.
 */
class ReadinessService
{
    /**
     * @return array{
     *   ready: bool,
     *   blockers: array<int,array{label:string, detail:string, route:?string, hard:bool}>,
     *   done: array<int,string>
     * }
     */
    public function check(Assessment $assessment): array
    {
        $blockers = [];
        $done     = [];

        // ── Who is being assessed ────────────────────────────────────────────
        $classes = $assessment->scopes->count();
        if ($classes === 0) {
            $blockers[] = [
                'label'  => 'No classes selected',
                'detail' => 'Without a class the entry grid has nobody to list. '
                            .'Add the class(es) this assessment covers.',
                'route'  => null,
                // Soft: marks entered directly still calculate correctly.
                'hard'   => false,
            ];
        } else {
            $students = $assessment->enrolledStudents()->count();
            $done[]   = $classes.' class(es) · '.$students.' student(s)';

            if ($students === 0) {
                $blockers[] = [
                    'label'  => 'No students in the selected classes',
                    'detail' => 'The classes on this assessment have no active students enrolled.',
                    'route'  => null,
                    'hard'   => false,
                ];
            }
        }

        // ── What is being assessed — this is where type matters ──────────────
        foreach ($this->typeRequirements($assessment) as $requirement) {
            $requirement['ok'] ? $done[] = $requirement['label'] : $blockers[] = [
                'label'  => $requirement['label'],
                'detail' => $requirement['detail'],
                'route'  => $requirement['route'] ?? null,
                'hard'   => $requirement['hard'] ?? true,
            ];
        }

        return ['ready' => $blockers === [], 'blockers' => $blockers, 'done' => $done];
    }

    /**
     * The one-line reason Calculate should refuse, or null when it may proceed.
     *
     * HARD blockers only — a soft finding is advice, and refusing on advice
     * would stop legitimate work. Deliberately the first one rather than all of
     * them: an error banner listing five things reads as noise, and the
     * checklist on the page already shows the full picture.
     */
    public function blockingReason(Assessment $assessment): ?string
    {
        foreach ($this->check($assessment)['blockers'] as $blocker) {
            if ($blocker['hard']) {
                return $blocker['label'].' — '.$blocker['detail'];
            }
        }

        return null;
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /**
     * What THIS type needs, in the type's own vocabulary.
     *
     * @return array<int,array{ok:bool, label:string, detail:string, route?:string}>
     */
    private function typeRequirements(Assessment $assessment): array
    {
        $type = $assessment->type;

        // A combined assessment holds no marks of its own — it folds other
        // assessments together. Without sources it is an empty shell, and this
        // is exactly the case where the old screen said nothing at all.
        if ($type->usesSourceAssessments()) {
            $sourceIds = AssessmentSource::where('assessment_id', $assessment->id)
                ->pluck('source_assessment_id');

            $checks = [[
                'ok'     => $sourceIds->isNotEmpty(),
                'label'  => $sourceIds->isNotEmpty()
                    ? $sourceIds->count().' source assessment(s) configured'
                    : 'Nothing to combine yet',
                'detail' => 'A combined assessment is built from other assessments’ results. '
                            .'Choose which ones contribute, and how much each is worth.',
                'route'  => 'admin.assessment.sources',
                // Hard: with no sources there is literally nothing to fold.
                'hard'   => true,
            ]];

            // Having sources is not the same as having anything to fold. A
            // source that has not been calculated yet contributes nothing, and
            // the combined exam then "calculates" to zero students and moves to
            // Calculated anyway — reporting success for an empty result. That
            // is exactly what happened on the live database: one source
            // configured, no results in it, "Calculated 0 student result(s)"
            // and a green banner.
            if ($sourceIds->isNotEmpty()) {
                $withResults = AssessmentResult::whereIn('assessment_id', $sourceIds)
                    ->distinct()->count('assessment_id');

                $checks[] = [
                    'ok'     => $withResults > 0,
                    'label'  => $withResults > 0
                        ? $withResults.' source(s) have results to fold'
                        : 'The source assessments have no results yet',
                    'detail' => 'A combined result is built from its sources’ results, so each source '
                                .'has to be calculated first. Until then there is nothing to combine.',
                    'route'  => 'admin.assessment.sources',
                    'hard'   => true,
                ];
            }

            return $checks;
        }

        // Indicator types are rated against learning outcomes, not marked out
        // of a total, so a subject list is not what they need — a curriculum is.
        if ($type->usesIndicatorEntry()) {
            $indicators = LearningOutcome::count();

            return [[
                'ok'     => $indicators > 0,
                'label'  => $indicators > 0
                    ? $indicators.' learning indicator(s) available'
                    : 'No evaluation curriculum yet',
                'detail' => 'This type rates students against learning outcomes. '
                            .'Build the curriculum (or load the CDC pack) before assessing.',
                'route'  => null,
                'hard'   => true,
            ]];
        }

        // Everything else is marked: it needs subjects, and it needs marks.
        $subjects = $assessment->subjects;
        $out = [[
            'ok'     => $subjects->isNotEmpty(),
            'label'  => $subjects->isNotEmpty()
                ? $subjects->count().' subject(s) with a mark scheme'
                : 'No subjects added',
            'detail' => 'Add the subjects being examined. Full and pass marks are taken '
                        .'from each subject’s own setup, and can be overridden here.',
            'route'  => null,
            'hard'   => true,
        ]];

        if ($subjects->isNotEmpty()) {
            $entered = AssessmentEntry::where('assessment_id', $assessment->id)
                ->whereNotIn('status', ['not_entered'])
                ->count();

            $out[] = [
                'ok'     => $entered > 0,
                'label'  => $entered > 0
                    ? $entered.' mark(s) entered'
                    : 'No marks entered yet',
                'detail' => 'Calculating with nothing entered would publish an empty result.',
                'route'  => 'admin.assessment.entry',
                'hard'   => true,
            ];
        }

        if ($type->usesCredits()) {
            $missing = $subjects->filter(fn ($s) => ! $s->credit_hours)->count();
            $out[] = [
                'ok'     => $subjects->isNotEmpty() && $missing === 0,
                'label'  => $missing === 0
                    ? 'Credit hours set on every subject'
                    : $missing.' subject(s) missing credit hours',
                'detail' => 'A semester result is credit-weighted, so a subject without '
                            .'credit hours cannot contribute to the GPA.',
                'route'  => null,
                // Soft: it calculates, the GPA just cannot weight that subject.
                'hard'   => false,
            ];
        }

        return $out;
    }
}
