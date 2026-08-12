<?php

namespace Tests\Feature\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\ExamTerm;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Grading builder versioning + terms setup (replacement map rows 2 and 8).
 *
 * The critical case is the mass-delete hole: the builder replaces bands with
 * bands()->delete(), which fires no model events — so without the controller
 * guard, a locked system's intervals could be silently rewritten and every
 * issued marksheet would re-grade on reprint.
 *
 * URLs note: the grading builder moved from admin/examination/grading-system to
 * admin/assessment/setup/grading-system in increment 22 — V2's Setup screen used
 * to link at the V1 URL, which meant the new engine could not be configured
 * without a V1 screen. The old GET still redirects for bookmarks.
 */
class GradingVersioningHttpTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private GradeScale $scale;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        $this->scale = GradeScale::create(['name' => 'NEB', 'methodology' => 'simple']);
        MarksGradeModel::create([
            'grade_scale_id' => $this->scale->id, 'name' => 'A', 'grade_point' => 3.6,
            'percent_from' => 35, 'percent_to' => 100,
        ]);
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

    private function builderPayload(array $overrides = []): array
    {
        return array_merge([
            'id'          => $this->scale->id,
            'name'        => 'NEB',
            'methodology' => 'simple',
            'intervals'   => [
                ['from' => 0, 'to' => 100, 'grade' => 'X', 'gp' => 1.0, 'remarks' => 'Rewritten'],
            ],
        ], $overrides);
    }

    // ── The mass-delete hole ────────────────────────────────────────────────

    public function test_an_unlocked_system_can_still_be_edited_through_the_builder(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup/grading-system'), $this->builderPayload())
            ->assertSessionHas('success');

        $this->assertSame('X', $this->scale->fresh()->bands()->first()->name);
    }

    public function test_a_locked_system_cannot_be_edited_and_its_bands_survive(): void
    {
        $this->scale->lock();

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup/grading-system'), $this->builderPayload())
            ->assertSessionHas('error');

        $bands = $this->scale->fresh()->bands;
        $this->assertSame(1, $bands->count(), 'the bands must not have been mass-deleted');
        $this->assertSame('A', $bands->first()->name, 'the original band is untouched');
    }

    public function test_a_band_of_a_locked_system_refuses_direct_model_edits_too(): void
    {
        $this->scale->lock();

        $this->expectException(\RuntimeException::class);

        $this->scale->fresh()->bands()->first()->update(['grade_point' => 4.0]);
    }

    // ── Versioning through the builder ──────────────────────────────────────

    public function test_new_version_creates_an_editable_draft_with_bands_carried_over(): void
    {
        $this->scale->lock();

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup/grading-system/'.$this->scale->id.'/new-version'))
            ->assertSessionHas('success');

        $draft = GradeScale::where('parent_scale_id', $this->scale->id)->firstOrFail();
        $this->assertSame(2, $draft->version);
        $this->assertSame(GradeScale::STATUS_DRAFT, $draft->status);
        $this->assertFalse($draft->isLocked());
        $this->assertSame(1, $draft->bands()->count(), 'bands carry over');

        // And the draft IS editable through the builder.
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup/grading-system'), $this->builderPayload(['id' => $draft->id]))
            ->assertSessionHas('success');
        $this->assertSame('X', $draft->fresh()->bands()->first()->name);
    }

    public function test_activating_a_draft_archives_its_parent_and_inherits_default(): void
    {
        $this->scale->update(['is_default' => true]);
        $this->scale->lock();
        $draft = $this->scale->fresh()->newVersion();

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup/grading-system/'.$draft->id.'/activate'))
            ->assertSessionHas('success');

        $this->assertSame(GradeScale::STATUS_ACTIVE, $draft->fresh()->status);
        $this->assertTrue($draft->fresh()->is_default, 'the default moves to the new version');
        $this->assertSame(GradeScale::STATUS_ARCHIVED, $this->scale->fresh()->status);
        $this->assertFalse($this->scale->fresh()->is_default);
    }

    public function test_only_a_draft_can_be_activated(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup/grading-system/'.$this->scale->id.'/activate'))
            ->assertSessionHas('error');
    }

    // ── Deletion guards ─────────────────────────────────────────────────────

    public function test_a_locked_system_cannot_be_deleted(): void
    {
        GradeScale::create(['name' => 'Other']);   // so the "last system" guard doesn't fire first
        $this->scale->lock();

        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/setup/grading-system/'.$this->scale->id.'/delete'))
            ->assertSessionHas('error');

        $this->assertNotNull(GradeScale::find($this->scale->id));
    }

    public function test_a_system_used_by_a_v2_assessment_cannot_be_deleted(): void
    {
        GradeScale::create(['name' => 'Other']);
        Assessment::create(['name' => 'Terminal', 'grading_system_id' => $this->scale->id]);

        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/setup/grading-system/'.$this->scale->id.'/delete'))
            ->assertSessionHas('error');

        $this->assertNotNull(GradeScale::find($this->scale->id));
    }

    // ── Terms ───────────────────────────────────────────────────────────────

    public function test_a_term_can_be_created_and_deleted_from_setup(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/setup-terms'), ['name' => 'First Terminal'])
            ->assertSessionHas('success');

        $term = ExamTerm::firstOrFail();
        $this->assertSame('First Terminal', $term->name);

        $this->actingAs($this->admin)
            ->delete($this->url('admin/assessment/setup-terms/'.$term->id))
            ->assertSessionHas('success');

        $this->assertSame(0, ExamTerm::count());
    }

    public function test_a_term_in_use_by_an_assessment_cannot_be_deleted(): void
    {
        $term = ExamTerm::create(['name' => 'Annual', 'sort_order' => 1, 'status' => 1]);
        Assessment::create(['name' => 'Annual Exam', 'exam_term_id' => $term->id]);

        $this->actingAs($this->admin)
            ->delete($this->url('admin/assessment/setup-terms/'.$term->id))
            ->assertSessionHas('error');

        $this->assertNotNull(ExamTerm::find($term->id));
    }

    public function test_a_teacher_cannot_manage_terms(): void
    {
        $teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams'],
        ]);

        $response = $this->actingAs($teacher)
            ->post($this->url('admin/assessment/setup-terms'), ['name' => 'Sneaky term']);

        $this->assertContains($response->status(), [403, 302]);
        $this->assertSame(0, ExamTerm::count());
    }
}
