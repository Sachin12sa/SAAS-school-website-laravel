<?php

namespace Tests\Feature\Assessment;

use App\Models\Assessment\CalculationProfile;
use App\Models\Assessment\GpaRule;
use App\Models\Assessment\PassCondition;
use App\Models\Assessment\PassRule;
use App\Models\Assessment\RankingRule;
use App\Models\Assessment\RemarkRule;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The seven result configuration objects.
 *
 * The behaviours locked down here are the ones the whole engine depends on:
 * pass/GPA/rank each independently optional, a pass-condition tree that
 * evaluates correctly, V1's ranking convention preserved as the default, and a
 * grading system that becomes immutable once it has graded somebody.
 */
class ResultRuleTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── Pass rule — optional, and a working condition tree ──────────────────

    public function test_a_disabled_pass_rule_never_fails_anyone(): void
    {
        $rule = PassRule::create(['name' => 'No pass concept', 'is_enabled' => false]);
        PassCondition::create([
            'pass_rule_id' => $rule->id, 'target' => 'total', 'value' => 999,
        ]);

        $this->assertTrue(
            $rule->passes(['total' => 0]),
            'a school recording marks only must never produce a fail'
        );
    }

    public function test_all_logic_requires_every_condition(): void
    {
        $rule = PassRule::create(['name' => 'Theory + Practical', 'logic' => PassRule::LOGIC_ALL]);
        PassCondition::create(['pass_rule_id' => $rule->id, 'target' => 'theory', 'value' => 27]);
        PassCondition::create(['pass_rule_id' => $rule->id, 'target' => 'practical', 'value' => 10]);

        $this->assertTrue($rule->passes(['theory' => 30, 'practical' => 12]));
        $this->assertFalse(
            $rule->passes(['theory' => 60, 'practical' => 8]),
            'a strong theory score must not rescue a failed practical'
        );
    }

    public function test_any_logic_requires_only_one_condition(): void
    {
        $rule = PassRule::create(['name' => 'Either', 'logic' => PassRule::LOGIC_ANY]);
        PassCondition::create(['pass_rule_id' => $rule->id, 'target' => 'total', 'value' => 80]);
        PassCondition::create(['pass_rule_id' => $rule->id, 'target' => 'theory', 'value' => 27]);

        $this->assertTrue($rule->passes(['total' => 40, 'theory' => 30]));
        $this->assertFalse($rule->passes(['total' => 40, 'theory' => 10]));
    }

    public function test_a_condition_for_a_value_the_subject_does_not_produce_is_ignored(): void
    {
        $rule = PassRule::create(['name' => 'With practical']);
        PassCondition::create(['pass_rule_id' => $rule->id, 'target' => 'total', 'value' => 35]);
        PassCondition::create(['pass_rule_id' => $rule->id, 'target' => 'practical', 'value' => 10]);

        // A theory-only subject reports no practical at all.
        $this->assertTrue(
            $rule->passes(['total' => 40, 'practical' => null]),
            'a practical condition must not fail a subject that has no practical'
        );
    }

    public function test_percentage_conditions_read_the_percent_context(): void
    {
        $rule = PassRule::create(['name' => 'Percent based']);
        PassCondition::create([
            'pass_rule_id' => $rule->id, 'target' => 'total',
            'value_type' => 'percent', 'value' => 40,
        ]);

        $this->assertTrue($rule->passes(['total' => 20, 'total_percent' => 50]));
        $this->assertFalse($rule->passes(['total' => 20, 'total_percent' => 33]));
    }

    public function test_an_enabled_rule_with_no_conditions_does_not_fail_everyone(): void
    {
        $rule = PassRule::create(['name' => 'Misconfigured']);

        $this->assertTrue(
            $rule->passes(['total' => 0]),
            'a misconfiguration must fail safe, not mass-fail a class'
        );
    }

    // ── Ranking rule ─────────────────────────────────────────────────────────

    public function test_ranking_defaults_reproduce_the_v1_convention(): void
    {
        $rule = RankingRule::create(['name' => 'Default']);

        $this->assertTrue($rule->is_enabled);
        $this->assertSame('class', $rule->population);
        $this->assertSame('percentage', $rule->metric);
        $this->assertSame('standard', $rule->tie_policy, 'V1 ranks 1,1,3');
        $this->assertTrue($rule->include_failed);
        $this->assertFalse($rule->include_absent, 'absent students are not ranked');
    }

    public function test_ranking_can_be_switched_off_entirely(): void
    {
        $rule = RankingRule::create(['name' => 'University', 'is_enabled' => false]);

        $this->assertFalse($rule->includes(isAbsent: false, isPass: true));
    }

    public function test_ranking_eligibility_excludes_absent_and_withheld_by_default(): void
    {
        $rule = RankingRule::create(['name' => 'Default']);

        $this->assertTrue($rule->includes(isAbsent: false, isPass: true));
        $this->assertTrue($rule->includes(isAbsent: false, isPass: false), 'failed students still rank');
        $this->assertFalse($rule->includes(isAbsent: true, isPass: true));
        $this->assertFalse($rule->includes(isAbsent: false, isPass: true, isWithheld: true));
    }

    // ── GPA rule ─────────────────────────────────────────────────────────────

    public function test_gpa_can_be_disabled_independently_of_grading(): void
    {
        $rule = GpaRule::create(['name' => 'No GPA', 'is_enabled' => false]);

        $this->assertFalse($rule->is_enabled);
    }

    // ── Remark rule ──────────────────────────────────────────────────────────

    public function test_remark_modes_expose_the_right_capabilities(): void
    {
        $none = RemarkRule::create(['name' => 'None']);
        $this->assertFalse($none->producesAutomatic());
        $this->assertFalse($none->allowsManual());

        $both = RemarkRule::create(['name' => 'Both', 'mode' => RemarkRule::MODE_BOTH]);
        $this->assertTrue($both->producesAutomatic());
        $this->assertTrue($both->allowsManual());
    }

    // ── Calculation profile ──────────────────────────────────────────────────

    public function test_rounding_policy_is_applied(): void
    {
        $halfUp = CalculationProfile::create(['name' => 'Half up', 'rounding' => 'half_up', 'decimals' => 0]);
        $floor  = CalculationProfile::create(['name' => 'Floor', 'rounding' => 'floor', 'decimals' => 0]);
        $none   = CalculationProfile::create(['name' => 'None', 'rounding' => 'none']);

        $this->assertSame(73.0, $halfUp->round(72.5));
        $this->assertSame(72.0, $floor->round(72.9));
        $this->assertSame(72.4567, $none->round(72.4567));
    }

    // ── Grading system versioning & immutability (security) ─────────────────

    public function test_a_grading_system_starts_unlocked_and_editable(): void
    {
        $scale = GradeScale::create(['name' => 'School Scale']);

        $this->assertFalse($scale->isLocked());
        $this->assertSame(1, $scale->version);

        $scale->update(['name' => 'Renamed']);
        $this->assertSame('Renamed', $scale->fresh()->name);
    }

    public function test_a_locked_grading_system_cannot_be_edited(): void
    {
        $scale = GradeScale::create(['name' => 'Used Scale']);
        $scale->lock();

        $this->assertTrue($scale->fresh()->isLocked());

        $this->expectException(\RuntimeException::class);
        $scale->fresh()->update(['methodology' => 'cgpa']);
    }

    public function test_a_locked_grading_system_may_still_be_archived(): void
    {
        $scale = GradeScale::create(['name' => 'Used Scale']);
        $scale->lock();

        // Status and default flag are administrative, not academic — they do not
        // change how anybody was graded, so they stay mutable.
        $scale->fresh()->update(['status' => GradeScale::STATUS_ARCHIVED]);

        $this->assertSame(GradeScale::STATUS_ARCHIVED, $scale->fresh()->status);
    }

    public function test_editing_a_locked_system_is_done_by_creating_a_new_version(): void
    {
        $scale = GradeScale::create(['name' => 'NEB', 'methodology' => 'simple']);
        MarksGradeModel::create([
            'grade_scale_id' => $scale->id, 'name' => 'A+', 'grade_point' => 4.0,
            'percent_from' => 90, 'percent_to' => 100,
        ]);
        $scale->lock();

        $v2 = $scale->fresh()->newVersion(['methodology' => 'credit_weighted']);

        $this->assertSame(2, $v2->version);
        $this->assertSame($scale->id, $v2->parent_scale_id);
        $this->assertSame(GradeScale::STATUS_DRAFT, $v2->status);
        $this->assertSame('credit_weighted', $v2->methodology);
        $this->assertFalse($v2->isLocked(), 'a fresh version is editable');
        $this->assertSame(1, $v2->bands()->count(), 'bands carry over to the new version');

        // The original is untouched, so previously issued results stay reproducible.
        $this->assertSame('simple', $scale->fresh()->methodology);
    }

    // ── Tenancy (security) ───────────────────────────────────────────────────

    public function test_rule_objects_are_scoped_to_their_tenant(): void
    {
        PassRule::create(['name' => 'Alpha rule']);
        RankingRule::create(['name' => 'Alpha ranking']);
        CalculationProfile::create(['name' => 'Alpha profile']);

        $this->assertSame(1, PassRule::count());

        $other = $this->createTenant('beta');
        tenancy()->end();
        tenancy()->initialize($other);

        $this->assertSame(0, PassRule::count(), 'another school must not see these rules');
        $this->assertSame(0, RankingRule::count());
        $this->assertSame(0, CalculationProfile::count());
    }
}
