<?php

namespace App\Services\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\RankingRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Assigns ranks to computed results, honouring the assessment's Ranking Rule.
 *
 * Ranking is optional and has four independent dimensions (V2 §17):
 *
 *   population   who is ranked against whom  (section / class / programme / institution)
 *   metric       what they are ranked on     (percentage / total / GPA)
 *   eligibility  who takes part at all       (failed / absent / withheld)
 *   tie policy   how equal scores share      (standard / dense / ordinal)
 *
 * The defaults reproduce V1's PositionService exactly — pass-first, then metric
 * descending, absent students unranked, ties sharing a position with the next
 * one skipped (1, 1, 3). A school that wants none of this simply disables the
 * rule and every rank stays null, which is what universities usually want.
 */
class RankingService
{
    /**
     * (Re)assign ranks for an assessment. Safe to re-run after a correction.
     *
     * @return array{ranked:int, groups:int, scope:?string}
     */
    public function rank(Assessment $assessment): array
    {
        $rule = $this->rule($assessment);

        // No rule, or ranking switched off: clear any stale ranks so a result
        // never keeps a position the current configuration does not justify.
        if (! $rule || ! $rule->is_enabled) {
            $cleared = AssessmentResult::forAssessment($assessment->id)
                ->whereNotNull('rank')
                ->update(['rank' => null, 'rank_scope' => null]);

            return ['ranked' => 0, 'groups' => 0, 'scope' => null, 'cleared' => $cleared];
        }

        $results = AssessmentResult::forAssessment($assessment->id)->get();
        if ($results->isEmpty()) {
            return ['ranked' => 0, 'groups' => 0, 'scope' => $rule->population];
        }

        $ranked = 0;
        $groups = $this->group($results, $rule);

        DB::transaction(function () use ($groups, $rule, &$ranked) {
            foreach ($groups as $group) {
                $ranked += $this->rankGroup($group, $rule);
            }
        });

        return ['ranked' => $ranked, 'groups' => $groups->count(), 'scope' => $rule->population];
    }

    // ── Grouping ─────────────────────────────────────────────────────────────

    /**
     * Split results into the populations that compete with each other.
     *
     * @return Collection<string, Collection<int, AssessmentResult>>
     */
    private function group(Collection $results, RankingRule $rule): Collection
    {
        return match ($rule->population) {
            'section' => $results->groupBy(fn (AssessmentResult $r) => $r->class_id.':'.$r->section_id),
            'class'   => $results->groupBy(fn (AssessmentResult $r) => (string) $r->class_id),
            // Programme and institution both compete school-wide with our data
            // model; programme separation arrives with the HE work.
            default   => collect(['all' => $results]),
        };
    }

    // ── Ranking one population ───────────────────────────────────────────────

    /** @param  Collection<int, AssessmentResult>  $group */
    private function rankGroup(Collection $group, RankingRule $rule): int
    {
        [$eligible, $excluded] = $group->partition(
            fn (AssessmentResult $r) => $rule->includes(
                isAbsent: $r->subjects_absent > 0,
                // A null is_pass means the school has no pass concept, which
                // must not be read as "failed" — treat it as passing for
                // eligibility so a marks-only school still ranks everyone.
                isPass: $r->is_pass !== false,
                isWithheld: false,
            )
        );

        // Anyone not taking part loses any rank they previously held.
        foreach ($excluded as $result) {
            $result->forceFill(['rank' => null, 'rank_scope' => $rule->population])->save();
        }

        $sorted = $this->sort($eligible, $rule);
        $this->assign($sorted, $rule);

        return $sorted->count();
    }

    /**
     * Pass-first, then the chosen metric descending — V1's convention.
     * Two students on the same percentage where one failed a subject are NOT
     * tied: the passing student ranks higher.
     *
     * @param  Collection<int, AssessmentResult>  $results
     * @return Collection<int, AssessmentResult>
     */
    private function sort(Collection $results, RankingRule $rule): Collection
    {
        return $results->sort(function (AssessmentResult $a, AssessmentResult $b) use ($rule) {
            $aPass = $a->is_pass !== false;
            $bPass = $b->is_pass !== false;
            if ($aPass !== $bPass) {
                return $aPass ? -1 : 1;
            }

            return $this->metric($b, $rule) <=> $this->metric($a, $rule);
        })->values();
    }

    private function metric(AssessmentResult $result, RankingRule $rule): float
    {
        return (float) match ($rule->metric) {
            'total' => $result->total_obtained,
            'gpa'   => $result->gpa ?? 0,
            default => $result->percentage ?? 0,
        };
    }

    /**
     * Walk the sorted list handing out positions.
     *
     *   standard  1, 1, 3   ties share; the next position is skipped
     *   dense     1, 1, 2   ties share; nothing is skipped
     *   ordinal   1, 2, 3   nobody shares
     *
     * @param  Collection<int, AssessmentResult>  $sorted
     */
    private function assign(Collection $sorted, RankingRule $rule): void
    {
        $position    = 0;   // how many rows we have walked
        $rank        = 0;   // the rank actually awarded
        $previousKey = null;

        foreach ($sorted as $result) {
            $position++;

            // Pass status is part of the tie key: a passing and a failing
            // student on the same percentage are not equal.
            $key = ($result->is_pass !== false ? 'p' : 'f')
                .':'.number_format($this->metric($result, $rule), 4, '.', '');

            if ($rule->tie_policy === RankingRule::TIE_POLICY_ORDINAL) {
                $rank = $position;
            } elseif ($previousKey !== null && $key === $previousKey) {
                // Tie — keep the rank already awarded.
            } elseif ($rule->tie_policy === RankingRule::TIE_POLICY_DENSE) {
                $rank++;
            } else {                               // standard
                $rank = $position;
            }

            $result->forceFill([
                'rank'       => $rank,
                'rank_scope' => $rule->population,
            ])->save();

            $previousKey = $key;
        }
    }

    private function rule(Assessment $assessment): ?RankingRule
    {
        return $assessment->ranking_rule_id
            ? RankingRule::find($assessment->ranking_rule_id)
            : null;
    }
}
