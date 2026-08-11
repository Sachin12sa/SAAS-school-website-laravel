<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentType;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentSource;
use App\Models\Assessment\GpaRule;
use App\Models\Assessment\PassRule;
use App\Models\Assessment\RankingRule;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\PresetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Source configuration UI and setup presets.
 *
 * Two guards carry the weight here: a combined assessment must not be able to
 * draw from something that already draws from it (a cycle would make dependent
 * recalculation recurse forever), and a preset must never destroy configuration
 * a school already has.
 */
class SourcesAndPresetsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $combined;
    private Assessment $terminal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        $this->combined = Assessment::create([
            'name' => 'Final Result', 'type' => AssessmentType::Combined->value,
        ]);
        $this->terminal = Assessment::create(['name' => 'First Terminal', 'status' => 'published']);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    // ── Source configuration ────────────────────────────────────────────────

    public function test_the_sources_screen_renders_for_a_combined_assessment(): void
    {
        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->combined->id.'/sources'))
            ->assertOk()
            ->assertSee('Combined Assessment Sources')
            ->assertSee('First Terminal');
    }

    public function test_the_sources_screen_404s_for_a_normal_examination(): void
    {
        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->terminal->id.'/sources'))
            ->assertNotFound();
    }

    public function test_a_source_can_be_added_as_the_base_exam(): void
    {
        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->combined->id.'/sources'),
            ['source_assessment_id' => $this->terminal->id, 'weight' => 30, 'is_base' => 1]
        )->assertSessionHas('success');

        $source = AssessmentSource::firstOrFail();
        $this->assertTrue($source->is_base);
        $this->assertEquals(30.0, (float) $source->weight);
    }

    public function test_only_one_source_can_be_the_base_exam(): void
    {
        $second = Assessment::create(['name' => 'Annual', 'status' => 'published']);

        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->combined->id.'/sources'),
            ['source_assessment_id' => $this->terminal->id, 'is_base' => 1]
        );
        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->combined->id.'/sources'),
            ['source_assessment_id' => $second->id, 'is_base' => 1]
        );

        $this->assertSame(1, AssessmentSource::where('is_base', true)->count());
        $this->assertSame(
            $second->id,
            (int) AssessmentSource::where('is_base', true)->first()->source_assessment_id
        );
    }

    public function test_an_assessment_cannot_be_its_own_source(): void
    {
        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->combined->id.'/sources'),
            ['source_assessment_id' => $this->combined->id]
        )->assertSessionHas('error');

        $this->assertSame(0, AssessmentSource::count());
    }

    public function test_a_circular_source_is_refused(): void
    {
        // "Final Result" already feeds "Grand Total". Making Grand Total a
        // source of Final Result would make dependent recalculation recurse.
        $grandTotal = Assessment::create([
            'name' => 'Grand Total', 'type' => AssessmentType::Combined->value, 'status' => 'calculated',
        ]);
        AssessmentSource::create([
            'assessment_id' => $grandTotal->id, 'source_assessment_id' => $this->combined->id,
        ]);

        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->combined->id.'/sources'),
            ['source_assessment_id' => $grandTotal->id]
        )->assertSessionHas('error');

        $this->assertSame(
            0,
            AssessmentSource::where('assessment_id', $this->combined->id)->count(),
            'the cycle must never be stored'
        );
    }

    public function test_the_method_and_weights_can_be_updated_together(): void
    {
        $source = AssessmentSource::create([
            'assessment_id' => $this->combined->id,
            'source_assessment_id' => $this->terminal->id,
            'weight' => 10,
        ]);

        $this->actingAs($this->admin)->put(
            $this->url('admin/assessment/'.$this->combined->id.'/sources'),
            ['combination_method' => 'average', 'weights' => [$source->id => 45]]
        )->assertSessionHas('success');

        $this->assertSame('average', $this->combined->fresh()->combination_method);
        $this->assertEquals(45.0, (float) $source->fresh()->weight);
    }

    public function test_a_teacher_cannot_configure_sources(): void
    {
        $teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams'],
        ]);

        // Setup is frozen for non-updaters via the update ability.
        $this->combined->update(['status' => 'verified']);

        $response = $this->actingAs($teacher)->post(
            $this->url('admin/assessment/'.$this->combined->id.'/sources'),
            ['source_assessment_id' => $this->terminal->id]
        );

        $this->assertContains($response->status(), [403, 302]);
        $this->assertSame(0, AssessmentSource::count());
    }

    // ── Presets ─────────────────────────────────────────────────────────────

    public function test_a_preset_creates_a_coherent_rule_set(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup-preset'), ['preset' => 'nepal_school'])
            ->assertSessionHas('success');

        $this->assertNotNull(GradeScale::where('name', 'NEB Grading')->first());
        $this->assertSame(7, MarksGradeModel::count(), 'A+ down to D');
        $this->assertNotNull(PassRule::where('name', 'Total ≥ 35%')->first());
        $this->assertNotNull(RankingRule::where('name', 'Class rank')->first());
    }

    public function test_the_marks_only_preset_deliberately_creates_no_pass_gpa_or_rank(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup-preset'), ['preset' => 'marks_only'])
            ->assertSessionHas('success');

        $this->assertNotNull(GradeScale::where('name', 'Simple Grading')->first());
        $this->assertSame(0, PassRule::count(), 'no pass concept is the configuration');
        $this->assertSame(0, GpaRule::count());
        $this->assertSame(0, RankingRule::count());
    }

    public function test_the_university_preset_switches_ranking_off_rather_than_omitting_it(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup-preset'), ['preset' => 'university_semester']);

        $rule = RankingRule::where('name', 'No ranking')->firstOrFail();
        $this->assertFalse($rule->is_enabled);
        $this->assertSame('cgpa', GpaRule::firstOrFail()->methodology);
    }

    public function test_applying_a_preset_twice_changes_nothing_the_second_time(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup-preset'), ['preset' => 'nepal_school']);

        $scales = GradeScale::count();
        $bands  = MarksGradeModel::count();
        $rules  = PassRule::count();

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup-preset'), ['preset' => 'nepal_school'])
            ->assertSessionHas('success');

        $this->assertSame($scales, GradeScale::count(), 'no duplicate grading system');
        $this->assertSame($bands, MarksGradeModel::count(), 'no duplicated bands');
        $this->assertSame($rules, PassRule::count());
    }

    public function test_a_preset_never_overwrites_an_existing_rule_of_the_same_name(): void
    {
        // The school has already tuned its own pass rule under that name.
        PassRule::create(['name' => 'Total ≥ 35%', 'logic' => PassRule::LOGIC_ANY]);

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup-preset'), ['preset' => 'nepal_school']);

        $this->assertSame(1, PassRule::count());
        $this->assertSame(
            PassRule::LOGIC_ANY,
            PassRule::first()->logic,
            'the school\'s own configuration must survive a preset'
        );
    }

    public function test_an_unknown_preset_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup-preset'), ['preset' => 'bogus'])
            ->assertSessionHasErrors('preset');
    }

    public function test_a_teacher_cannot_apply_a_preset(): void
    {
        $teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams', 'result'],
        ]);

        $response = $this->actingAs($teacher)
            ->post($this->url('admin/assessment/setup-preset'), ['preset' => 'nepal_school']);

        $this->assertContains($response->status(), [403, 302]);
        $this->assertSame(0, GradeScale::count());
    }

    public function test_the_setup_screen_offers_the_presets(): void
    {
        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/setup'))
            ->assertOk()
            ->assertSee('Quick setup')
            ->assertSee('Nepal school');
    }

    public function test_presets_are_tenant_scoped(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup-preset'), ['preset' => 'nepal_school']);

        $beta = $this->createTenant('beta');
        tenancy()->end();
        tenancy()->initialize($beta);

        $this->assertSame(0, GradeScale::count(), 'another school gets none of it');
        $this->assertSame(0, PassRule::count());
    }
}
