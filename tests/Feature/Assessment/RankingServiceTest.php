<?php

namespace Tests\Feature\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\RankingRule;
use App\Models\Tenant;
use App\Services\Assessment\RankingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Ranking.
 *
 * The default configuration must reproduce V1's PositionService exactly, and
 * every dimension (population, metric, eligibility, tie policy) must be
 * independently controllable — including being switched off entirely.
 */
class RankingServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private RankingService $svc;
    private Assessment $assessment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->svc        = new RankingService();
        $this->assessment = Assessment::create(['name' => 'First Terminal']);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    /** @param array<string,mixed> $attrs */
    private function makeResult(int $studentId, float $percentage, array $attrs = []): AssessmentResult
    {
        return AssessmentResult::create(array_merge([
            'assessment_id'  => $this->assessment->id,
            'student_id'     => $studentId,
            'class_id'       => 1,
            'section_id'     => 1,
            'percentage'     => $percentage,
            'total_obtained' => $percentage,
            'is_pass'        => true,
        ], $attrs));
    }

    private function useRule(array $attrs = []): RankingRule
    {
        $rule = RankingRule::create(array_merge(['name' => 'Rule'], $attrs));
        $this->assessment->update(['ranking_rule_id' => $rule->id]);
        $this->assessment->refresh();

        return $rule;
    }

    /** @return array<int,?int> student_id => rank */
    private function ranks(): array
    {
        return AssessmentResult::forAssessment($this->assessment->id)
            ->get()->mapWithKeys(fn ($r) => [(int) $r->student_id => $r->rank])->all();
    }

    // ── Defaults reproduce V1 ───────────────────────────────────────────────

    public function test_default_ranking_is_standard_1_1_3(): void
    {
        $this->useRule();
        $this->makeResult(1, 90.0);
        $this->makeResult(2, 90.0);
        $this->makeResult(3, 80.0);

        $this->svc->rank($this->assessment);

        $ranks = $this->ranks();
        $this->assertSame(1, $ranks[1]);
        $this->assertSame(1, $ranks[2], 'tied students share the position');
        $this->assertSame(3, $ranks[3], 'the next position is skipped — 1, 1, 3');
    }

    public function test_passing_students_rank_above_failing_ones_on_the_same_score(): void
    {
        $this->useRule();
        $this->makeResult(1, 70.0, ['is_pass' => false]);
        $this->makeResult(2, 70.0, ['is_pass' => true]);

        $this->svc->rank($this->assessment);

        $ranks = $this->ranks();
        $this->assertSame(1, $ranks[2], 'the passing student ranks first');
        $this->assertSame(2, $ranks[1], 'and is not tied with the failing one');
    }

    public function test_absent_students_are_not_ranked_by_default(): void
    {
        $this->useRule();
        $this->makeResult(1, 90.0);
        $this->makeResult(2, 0.0, ['subjects_absent' => 1]);

        $this->svc->rank($this->assessment);

        $ranks = $this->ranks();
        $this->assertSame(1, $ranks[1]);
        $this->assertNull($ranks[2], 'absent students get no numeric rank');
    }

    public function test_failed_students_are_ranked_by_default(): void
    {
        $this->useRule();
        $this->makeResult(1, 90.0);
        $this->makeResult(2, 20.0, ['is_pass' => false]);

        $this->svc->rank($this->assessment);

        $this->assertSame(2, $this->ranks()[2]);
    }

    // ── Tie policies ────────────────────────────────────────────────────────

    public function test_dense_policy_does_not_skip_a_position(): void
    {
        $this->useRule(['tie_policy' => RankingRule::TIE_POLICY_DENSE]);
        $this->makeResult(1, 90.0);
        $this->makeResult(2, 90.0);
        $this->makeResult(3, 80.0);

        $this->svc->rank($this->assessment);

        $ranks = $this->ranks();
        $this->assertSame([1, 1, 2], [$ranks[1], $ranks[2], $ranks[3]]);
    }

    public function test_ordinal_policy_gives_everyone_a_distinct_rank(): void
    {
        $this->useRule(['tie_policy' => RankingRule::TIE_POLICY_ORDINAL]);
        $this->makeResult(1, 90.0);
        $this->makeResult(2, 90.0);
        $this->makeResult(3, 80.0);

        $this->svc->rank($this->assessment);

        $this->assertSame([1, 2, 3], array_values($this->ranks()));
    }

    // ── Metric ──────────────────────────────────────────────────────────────

    public function test_ranking_can_use_gpa_instead_of_percentage(): void
    {
        $this->useRule(['metric' => 'gpa']);
        $this->makeResult(1, 90.0, ['gpa' => 2.0]);
        $this->makeResult(2, 50.0, ['gpa' => 4.0]);

        $this->svc->rank($this->assessment);

        $ranks = $this->ranks();
        $this->assertSame(1, $ranks[2], 'the higher GPA wins even on a lower percentage');
        $this->assertSame(2, $ranks[1]);
    }

    // ── Population ──────────────────────────────────────────────────────────

    public function test_section_population_ranks_within_each_section(): void
    {
        $this->useRule(['population' => 'section']);
        $this->makeResult(1, 90.0, ['section_id' => 1]);
        $this->makeResult(2, 80.0, ['section_id' => 1]);
        $this->makeResult(3, 70.0, ['section_id' => 2]);

        $this->svc->rank($this->assessment);

        $ranks = $this->ranks();
        $this->assertSame(1, $ranks[1]);
        $this->assertSame(2, $ranks[2]);
        $this->assertSame(1, $ranks[3], 'a different section starts again at 1');
    }

    public function test_class_population_ranks_across_sections(): void
    {
        $this->useRule(['population' => 'class']);
        $this->makeResult(1, 90.0, ['section_id' => 1]);
        $this->makeResult(2, 80.0, ['section_id' => 2]);

        $this->svc->rank($this->assessment);

        $this->assertSame([1, 2], array_values($this->ranks()));
    }

    // ── Optionality ─────────────────────────────────────────────────────────

    public function test_no_ranking_rule_means_nobody_is_ranked(): void
    {
        $this->makeResult(1, 90.0);
        $this->makeResult(2, 80.0);

        $out = $this->svc->rank($this->assessment);

        $this->assertSame(0, $out['ranked']);
        $this->assertNull($this->ranks()[1]);
    }

    public function test_disabling_ranking_clears_existing_ranks(): void
    {
        $this->useRule();
        $this->makeResult(1, 90.0);
        $this->makeResult(2, 80.0);
        $this->svc->rank($this->assessment);
        $this->assertSame(1, $this->ranks()[1]);

        // The school turns ranking off — stale positions must not survive.
        RankingRule::find($this->assessment->ranking_rule_id)->update(['is_enabled' => false]);
        $this->svc->rank($this->assessment->fresh());

        $this->assertNull($this->ranks()[1]);
        $this->assertNull($this->ranks()[2]);
    }

    public function test_a_marks_only_school_still_ranks_everyone(): void
    {
        // is_pass null = no pass concept configured. That must not be read as
        // "failed" and drop the whole class out of ranking.
        $this->useRule();
        $this->makeResult(1, 90.0, ['is_pass' => null]);
        $this->makeResult(2, 80.0, ['is_pass' => null]);

        $this->svc->rank($this->assessment);

        $this->assertSame([1, 2], array_values($this->ranks()));
    }

    // ── Re-running ──────────────────────────────────────────────────────────

    public function test_reranking_after_a_correction_updates_positions(): void
    {
        $this->useRule();
        $this->makeResult(1, 90.0);
        $r2 = $this->makeResult(2, 80.0);
        $this->svc->rank($this->assessment);
        $this->assertSame(2, $this->ranks()[2]);

        $r2->update(['percentage' => 95.0, 'total_obtained' => 95.0]);
        $this->svc->rank($this->assessment);

        $ranks = $this->ranks();
        $this->assertSame(1, $ranks[2], 'the corrected student moves to the top');
        $this->assertSame(2, $ranks[1]);
    }
}
