<?php

namespace Tests\Feature\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\CalculationProfile;
use App\Models\Assessment\GpaRule;
use App\Models\Assessment\PassRule;
use App\Models\Assessment\RankingRule;
use App\Models\Assessment\RemarkRule;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Setup — rule object CRUD.
 *
 * The two behaviours that matter most: only an admin touches school-wide
 * result policy, and a rule an assessment references cannot be deleted out
 * from under it.
 */
class AssessmentSetupTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin   = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams', 'result'],
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function url(string $path = ''): string
    {
        return $this->tenantUrl($this->tenant, 'admin/assessment/setup'.$path);
    }

    // ── Access ──────────────────────────────────────────────────────────────

    public function test_an_admin_can_open_setup(): void
    {
        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('Assessment Setup');
    }

    public function test_a_teacher_with_exam_permissions_cannot_open_setup(): void
    {
        $response = $this->actingAs($this->teacher)->get($this->url());

        $this->assertContains(
            $response->status(), [403, 302],
            'school-wide result policy is admin territory'
        );
    }

    public function test_a_teacher_cannot_create_rules_either(): void
    {
        $response = $this->actingAs($this->teacher)
            ->post($this->url('/ranking'), ['name' => 'Sneaky', 'population' => 'class',
                'metric' => 'percentage', 'tie_policy' => 'standard']);

        $this->assertContains($response->status(), [403, 302]);
        $this->assertSame(0, RankingRule::count());
    }

    // ── Creation ────────────────────────────────────────────────────────────

    public function test_a_pass_rule_is_created_with_its_conditions(): void
    {
        $this->actingAs($this->admin)->post($this->url('/pass'), [
            'name' => 'Theory + Practical', 'logic' => 'all', 'ng_treatment' => 'ignore',
            'conditions' => [
                ['target' => 'theory', 'value' => 27, 'value_type' => 'marks'],
                ['target' => 'practical', 'value' => 10, 'value_type' => 'marks'],
                ['target' => '', 'value' => ''],   // the blank form slot
            ],
        ])->assertSessionHas('success');

        $rule = PassRule::with('conditions')->firstOrFail();
        $this->assertSame('Theory + Practical', $rule->name);
        $this->assertSame(2, $rule->conditions->count(), 'the blank slot is ignored');
    }

    public function test_ranking_gpa_remark_and_profile_rules_are_created(): void
    {
        $this->actingAs($this->admin)->post($this->url('/ranking'), [
            'name' => 'Class rank', 'population' => 'class',
            'metric' => 'percentage', 'tie_policy' => 'standard', 'include_failed' => 1,
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->post($this->url('/gpa'), [
            'name' => 'NEB GPA', 'methodology' => 'credit_weighted',
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->post($this->url('/remark'), [
            'name' => 'Band remark', 'mode' => 'both', 'source' => 'grade_band',
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->post($this->url('/profile'), [
            'name' => 'Weighted', 'method' => 'weighted', 'rounding' => 'half_up',
        ])->assertSessionHas('success');

        $this->assertSame(1, RankingRule::count());
        $this->assertSame(1, GpaRule::count());
        $this->assertSame(1, RemarkRule::count());
        $this->assertSame(1, CalculationProfile::count());
    }

    public function test_an_unknown_rule_type_is_a_404(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('/bogus'), ['name' => 'X'])
            ->assertNotFound();
    }

    // ── Deletion & the in-use guard ─────────────────────────────────────────

    public function test_an_unused_rule_can_be_deleted(): void
    {
        $rule = RankingRule::create(['name' => 'Unused']);

        $this->actingAs($this->admin)
            ->delete($this->url('/ranking/'.$rule->id))
            ->assertSessionHas('success');

        $this->assertSame(0, RankingRule::count());
    }

    public function test_a_rule_in_use_by_an_assessment_cannot_be_deleted(): void
    {
        $rule = PassRule::create(['name' => 'Live rule']);
        Assessment::create(['name' => 'Terminal', 'pass_rule_id' => $rule->id]);

        $this->actingAs($this->admin)
            ->delete($this->url('/pass/'.$rule->id))
            ->assertSessionHas('error');

        $this->assertSame(1, PassRule::count(), 'deleting it would orphan the assessment\'s configuration');
    }

    public function test_deleting_a_pass_rule_removes_its_conditions_too(): void
    {
        $this->actingAs($this->admin)->post($this->url('/pass'), [
            'name' => 'Doomed', 'logic' => 'all', 'ng_treatment' => 'ignore',
            'conditions' => [['target' => 'total', 'value' => 35, 'value_type' => 'marks']],
        ]);

        $rule = PassRule::firstOrFail();
        $this->actingAs($this->admin)->delete($this->url('/pass/'.$rule->id));

        $this->assertSame(0, PassRule::count());
        $this->assertSame(0, \App\Models\Assessment\PassCondition::count(), 'no orphaned conditions');
    }

    // ── Defaults ────────────────────────────────────────────────────────────

    public function test_making_a_rule_default_unsets_the_previous_default(): void
    {
        $a = RankingRule::create(['name' => 'A', 'is_default' => true]);
        $b = RankingRule::create(['name' => 'B']);

        $this->actingAs($this->admin)
            ->post($this->url('/ranking/'.$b->id.'/default'))
            ->assertSessionHas('success');

        $this->assertFalse($a->fresh()->is_default);
        $this->assertTrue($b->fresh()->is_default);
    }

    // ── Tenancy ─────────────────────────────────────────────────────────────

    public function test_rules_are_not_visible_to_another_school(): void
    {
        PassRule::create(['name' => 'Alpha rule']);

        $beta      = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $this->actingAs($betaAdmin)
            ->get($this->tenantUrl($beta, 'admin/assessment/setup'))
            ->assertOk()
            ->assertDontSee('Alpha rule');
    }
}
