<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The examination dashboard.
 *
 * It is a set of work queues, so what matters is that each queue shows the
 * right things — and that a metric is omitted rather than faked when the school
 * has not configured the thing it measures.
 */
class AssessmentDashboardTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function url(): string
    {
        return $this->tenantUrl($this->tenant, 'admin/assessment/dashboard');
    }

    private function make(string $name, AssessmentStatus $status): Assessment
    {
        return Assessment::create(['name' => $name, 'status' => $status->value]);
    }

    public function test_the_dashboard_renders(): void
    {
        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('Examination Dashboard');
    }

    public function test_the_dashboard_route_is_not_swallowed_by_the_id_route(): void
    {
        // {assessment} is digit-constrained, so 'dashboard' must reach the
        // dashboard controller rather than 404 as a missing assessment.
        $this->actingAs($this->admin)->get($this->url())->assertOk();
    }

    public function test_work_queues_show_the_right_assessments(): void
    {
        $this->make('Needs verifying', AssessmentStatus::Calculated);
        $this->make('Needs approving', AssessmentStatus::Verified);
        $this->make('Still a draft', AssessmentStatus::Draft);

        $response = $this->actingAs($this->admin)->get($this->url())->assertOk();

        $response->assertSee('Needs verifying');
        $response->assertSee('Needs approving');
        $response->assertSee('Still a draft');
    }

    public function test_entry_progress_is_reported(): void
    {
        $assessment = $this->make('Terminal', AssessmentStatus::Draft);
        $subject = AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        $theory = AssessmentComponent::create([
            'assessment_subject_id' => $subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 100,
        ]);

        $entries = new EntryService();
        $entries->record($theory, 101, 60.0, EntryStatus::Entered, $this->admin);
        $entries->record($theory, 102, null, EntryStatus::NotEntered, $this->admin);

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('1/2');   // one of two entered
    }

    public function test_a_published_assessment_without_a_pass_rule_shows_no_pass_rate(): void
    {
        $assessment = $this->make('Marks only', AssessmentStatus::Published);
        AssessmentResult::create([
            'assessment_id' => $assessment->id, 'student_id' => 201,
            'percentage' => 80, 'is_pass' => null,     // no pass concept
        ]);

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('no pass/fail');
    }

    public function test_a_published_assessment_with_a_pass_rule_shows_its_pass_rate(): void
    {
        $assessment = $this->make('Graded', AssessmentStatus::Published);
        AssessmentResult::create([
            'assessment_id' => $assessment->id, 'student_id' => 301,
            'percentage' => 80, 'is_pass' => true,
        ]);
        AssessmentResult::create([
            'assessment_id' => $assessment->id, 'student_id' => 302,
            'percentage' => 20, 'is_pass' => false,
        ]);

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('pass 50%');
    }

    public function test_withheld_results_are_surfaced(): void
    {
        $this->make('Held back', AssessmentStatus::Withheld);

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('needs resolution')
            ->assertSee('Held back');
    }

    public function test_staff_without_exam_permission_cannot_open_it(): void
    {
        $outsider = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'librarian', 'permissions' => [],
        ]);

        $response = $this->actingAs($outsider)->get($this->url());

        $this->assertContains($response->status(), [403, 302]);
    }

    public function test_one_school_does_not_see_another_schools_assessments(): void
    {
        $this->make('Alpha exam', AssessmentStatus::Draft);

        $beta      = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $this->actingAs($betaAdmin)
            ->get($this->tenantUrl($beta, 'admin/assessment/dashboard'))
            ->assertOk()
            ->assertDontSee('Alpha exam');
    }
}
