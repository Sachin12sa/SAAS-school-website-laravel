<?php

namespace Tests\Feature\Assessment;

use App\Models\Cas\CasAssessment;
use App\Models\Cas\CurriculumUnit;
use App\Models\Cas\LearningOutcome;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Cas\CasResultService;
use App\Services\Cas\CasSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase D — CAS both ways: the CDC guideline and a school's own scheme.
 *
 * A Nepali school commonly has to follow CDC 2083 for the grades it covers and
 * is free to run its own continuous assessment elsewhere. Both must work in the
 * same year without a code change, so the rule set is chosen PER CLASS.
 *
 * The difference is not a refinement, it is a different question:
 *
 *   CDC     every indicator counts equally, so a unit contributes in
 *           proportion to how many indicators it has. Government rule.
 *   Custom  each unit's contribution is DECLARED — Homework 20%, Project 50%.
 *
 * The 15-test CDC characterisation suite (CasRegressionTest) is the guard on
 * this work: the government arithmetic must come out byte-identical.
 */
class CasDualModeTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $student;
    private int $classId;
    private int $subjectId;
    private int $sessionId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $now = now();

        $this->classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '4', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->subjectId = DB::table('subjects')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Nepali', 'status' => 0, 'is_delete' => 0,
            'theory_full_marks' => 0, 'theory_pass_marks' => 0,
            'practical_full_marks' => 0, 'practical_pass_marks' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->sessionId = DB::table('academic_sessions')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '2082', 'is_current' => 1,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $this->classId, 'roll_number' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    /**
     * A unit with $count indicators, all rated $rating.
     * With the default 4 levels, a rating of 4 is 100% and 2 is 50%.
     */
    private function unit(string $title, int $count, ?int $rating, ?float $weight = null): CurriculumUnit
    {
        $unit = CurriculumUnit::create([
            'class_id' => $this->classId, 'subject_id' => $this->subjectId,
            'title' => $title, 'weight' => $weight, 'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        for ($i = 0; $i < $count; $i++) {
            $outcome = LearningOutcome::create([
                'curriculum_unit_id' => $unit->id,
                'description' => $title.' outcome '.($i + 1),
                'is_active' => true,
            ]);

            if ($rating !== null) {
                CasAssessment::create([
                    'student_id' => $this->student->id,
                    'learning_outcome_id' => $outcome->id,
                    'academic_session_id' => $this->sessionId,
                    'regular_rating' => $rating,
                ]);
            }
        }

        return $unit;
    }

    private function subjectPercent(): ?float
    {
        return app(CasResultService::class)->subjectResult(
            $this->student->id, $this->classId, $this->subjectId, $this->sessionId
        )['percent'];
    }

    private function setMode(string $mode): void
    {
        CasSettings::saveModes([$this->classId => $mode]);
        SiteSetting::bustCache();
    }

    // ── The default is CDC ───────────────────────────────────────────────────

    public function test_a_class_defaults_to_the_cdc_guideline(): void
    {
        // CDC is what a Nepali school is held to unless it deliberately chose
        // otherwise, so it must not require configuration to get.
        $this->assertSame(CasSettings::MODE_CDC, CasSettings::modeFor($this->classId));
        $this->assertSame(CasSettings::MODE_CDC, CasSettings::modeFor(null));
    }

    public function test_cdc_counts_every_indicator_equally(): void
    {
        // 1 indicator at 4/4 (100%) and 3 indicators at 2/4 (50%).
        // CDC: (4 + 2+2+2) / (4 × 4) × 100 = 62.5 — the big unit dominates
        // because it has more indicators.
        $this->unit('Small', 1, 4);
        $this->unit('Large', 3, 2);

        $this->assertEqualsWithDelta(62.5, $this->subjectPercent(), 0.01);
    }

    // ── The school's own scheme ──────────────────────────────────────────────

    public function test_custom_mode_combines_units_by_their_declared_weight(): void
    {
        // Same ratings as above, but the school says the small unit is worth
        // half the subject. 100% × 50 + 50% × 50 = 75%.
        $this->unit('Small', 1, 4, 50);
        $this->unit('Large', 3, 2, 50);

        $this->setMode(CasSettings::MODE_CUSTOM);

        $this->assertEqualsWithDelta(75.0, $this->subjectPercent(), 0.01);
    }

    public function test_a_realistic_weighted_scheme(): void
    {
        // Homework 20% at 50%, Classwork 30% at 100%, Project 50% at 100%.
        // = (50×20 + 100×30 + 100×50) / 100 = 90%
        $this->unit('Homework', 2, 2, 20);
        $this->unit('Classwork', 2, 4, 30);
        $this->unit('Project', 1, 4, 50);

        $this->setMode(CasSettings::MODE_CUSTOM);

        $this->assertEqualsWithDelta(90.0, $this->subjectPercent(), 0.01);
    }

    public function test_an_unrated_unit_is_excluded_rather_than_counted_as_zero(): void
    {
        // Half a term's work scored 100% must read as 100%, not 50%. Counting
        // an unassessed area as zero would tell a family their child failed
        // work nobody has marked.
        $this->unit('Done', 2, 4, 50);
        $this->unit('Not started yet', 2, null, 50);

        $this->setMode(CasSettings::MODE_CUSTOM);

        $this->assertEqualsWithDelta(100.0, $this->subjectPercent(), 0.01);
    }

    public function test_a_unit_with_no_weight_falls_back_to_one(): void
    {
        // A half-configured scheme must still produce a defensible number
        // rather than nothing at all.
        $this->unit('Weighted', 1, 4, 3);
        $this->unit('Unweighted', 1, 2);      // weight null → counts as 1

        $this->setMode(CasSettings::MODE_CUSTOM);

        // (100×3 + 50×1) / 4 = 87.5
        $this->assertEqualsWithDelta(87.5, $this->subjectPercent(), 0.01);
    }

    public function test_nothing_rated_at_all_is_null_not_zero(): void
    {
        $this->unit('Nothing', 2, null, 50);
        $this->setMode(CasSettings::MODE_CUSTOM);

        $this->assertNull($this->subjectPercent());
    }

    // ── Both in the same year ────────────────────────────────────────────────

    public function test_two_classes_can_run_different_rule_sets_at_once(): void
    {
        // The whole point: CDC where it is required, the school's own scheme
        // where it is not — in the same year, without a code change.
        $other = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '7', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        CasSettings::saveModes([
            $this->classId => CasSettings::MODE_CDC,
            $other         => CasSettings::MODE_CUSTOM,
        ]);
        SiteSetting::bustCache();

        $this->assertSame(CasSettings::MODE_CDC, CasSettings::modeFor($this->classId));
        $this->assertSame(CasSettings::MODE_CUSTOM, CasSettings::modeFor($other));
    }

    public function test_switching_a_class_to_custom_does_not_disturb_another(): void
    {
        $this->unit('Small', 1, 4);
        $this->unit('Large', 3, 2);

        $other = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '7', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        CasSettings::saveModes([$other => CasSettings::MODE_CUSTOM]);
        SiteSetting::bustCache();

        // This class was never switched, so it keeps the CDC figure exactly.
        $this->assertEqualsWithDelta(62.5, $this->subjectPercent(), 0.01);
    }

    // ── The screens ──────────────────────────────────────────────────────────

    public function test_settings_offers_a_rule_set_per_class(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/evaluation/settings'))
            ->assertOk()
            ->assertSee('Rule set per class')
            ->assertSee('CDC 2083')
            ->assertSee('modes['.$this->classId.']', false);
    }

    public function test_the_weight_field_appears_only_where_it_does_something(): void
    {
        // Showing a weight box under CDC would invite a school to set a number
        // the guideline then ignores.
        $url = $this->tenantUrl($this->tenant, 'admin/assessment/evaluation/curriculum')
            .'?class_id='.$this->classId.'&subject_id='.$this->subjectId;

        $this->actingAs($this->admin)->get($url)->assertOk()->assertDontSee('name="weight"', false);

        $this->setMode(CasSettings::MODE_CUSTOM);

        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('name="weight"', false);
    }

    public function test_the_mode_is_reported_with_the_result(): void
    {
        // A figure whose rule set is invisible cannot be checked by anyone.
        $this->unit('Unit', 1, 4);

        $result = app(CasResultService::class)->subjectResult(
            $this->student->id, $this->classId, $this->subjectId, $this->sessionId
        );

        $this->assertSame(CasSettings::MODE_CDC, $result['mode']);
    }
}
