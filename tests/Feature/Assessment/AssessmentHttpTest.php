<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The HTTP surface.
 *
 * These drive real requests through routing, tenancy, the permission
 * middleware, the policy and the governance service — which is the only way to
 * prove the section is reachable by the right people and refused to everyone
 * else. A route that works in a unit test but 403s behind
 * EnforceAdminRoutePermissions has bitten this project before.
 */
class AssessmentHttpTest extends TestCase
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

    private function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    private function assessment(AssessmentStatus $status = AssessmentStatus::Draft): Assessment
    {
        return Assessment::create(['name' => 'First Terminal', 'status' => $status->value]);
    }

    // ── Reachability ────────────────────────────────────────────────────────

    public function test_the_assessment_list_is_reachable_by_staff_with_exam_permission(): void
    {
        $this->actingAs($this->teacher)
            ->get($this->url('admin/assessment'))
            ->assertOk()
            ->assertSee('Assessments');
    }

    public function test_guests_are_redirected_away(): void
    {
        $this->get($this->url('admin/assessment'))->assertRedirect();
    }

    public function test_staff_without_exam_permission_are_refused(): void
    {
        $outsider = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'librarian', 'permissions' => [],
        ]);

        $response = $this->actingAs($outsider)->get($this->url('admin/assessment'));

        $this->assertContains($response->status(), [403, 302], 'the section must not open for unrelated staff');
    }

    // ── Creating ────────────────────────────────────────────────────────────

    public function test_an_assessment_can_be_created_with_scope(): void
    {
        $response = $this->actingAs($this->admin)->post($this->url('admin/assessment'), [
            'name'      => 'First Terminal 2082',
            'type'      => AssessmentType::Examination->value,
            'class_ids' => [1, 2],
        ]);

        $assessment = Assessment::firstOrFail();
        $response->assertRedirect($this->url('admin/assessment/'.$assessment->id));

        $this->assertSame('First Terminal 2082', $assessment->name);
        $this->assertSame(AssessmentStatus::Draft, $assessment->status);
        $this->assertSame(2, AssessmentScope::where('assessment_id', $assessment->id)->count());
    }

    public function test_creating_without_a_name_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment'), ['type' => 'examination'])
            ->assertSessionHasErrors('name');

        $this->assertSame(0, Assessment::count());
    }

    public function test_the_detail_page_renders_the_lifecycle(): void
    {
        $assessment = $this->assessment();

        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$assessment->id))
            ->assertOk()
            ->assertSee('First Terminal')
            ->assertSee('Calculate results');
    }

    // ── Governance through HTTP ─────────────────────────────────────────────

    public function test_publishing_out_of_order_is_refused_with_a_truthful_message(): void
    {
        $assessment = $this->assessment(AssessmentStatus::Calculated);

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$assessment->id.'/publish'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(AssessmentStatus::Calculated, $assessment->fresh()->status);
    }

    public function test_a_teacher_cannot_publish_through_http(): void
    {
        $assessment = $this->assessment(AssessmentStatus::Approved);

        $this->actingAs($this->teacher)
            ->post($this->url('admin/assessment/'.$assessment->id.'/publish'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(
            AssessmentStatus::Approved,
            $assessment->fresh()->status,
            'the results must not reach families'
        );
    }

    public function test_an_admin_can_walk_the_lifecycle_through_http(): void
    {
        $assessment = $this->assessment(AssessmentStatus::Calculated);

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$assessment->id.'/verify'))
            ->assertSessionHas('success');
        $this->assertSame(AssessmentStatus::Verified, $assessment->fresh()->status);

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$assessment->id.'/approve'))
            ->assertSessionHas('success');
        $this->assertSame(AssessmentStatus::Approved, $assessment->fresh()->status);

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$assessment->id.'/publish'))
            ->assertSessionHas('success');
        $this->assertSame(AssessmentStatus::Published, $assessment->fresh()->status);
    }

    public function test_returning_requires_a_reason(): void
    {
        $assessment = $this->assessment(AssessmentStatus::Verified);

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$assessment->id.'/return'), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(AssessmentStatus::Verified, $assessment->fresh()->status);
    }

    public function test_governance_actions_reject_get_requests(): void
    {
        $assessment = $this->assessment(AssessmentStatus::Approved);

        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$assessment->id.'/publish'))
            ->assertStatus(405);
    }

    // ── Tenancy ─────────────────────────────────────────────────────────────

    public function test_an_assessment_cannot_be_opened_from_another_school(): void
    {
        $assessment = $this->assessment();

        $beta      = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $response = $this->actingAs($betaAdmin)
            ->get($this->tenantUrl($beta, 'admin/assessment/'.$assessment->id));

        $this->assertContains(
            $response->status(), [403, 404, 302],
            'one school must never open another school\'s assessment'
        );
    }
}
