<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The four workspace hubs — Marks, Results, Reports, Analytics.
 *
 * These are the destinations for four of the seven sidebar items, so the tests
 * here are about what each queue is allowed to show. Three rules carry most of
 * the weight:
 *
 *   - Marks lists only assessments still open for entry, and tells "not
 *     started" apart from "0% of a started job".
 *   - Reports lists only PUBLISHED assessments — a marksheet from an unreleased
 *     result contradicts what the school actually issued.
 *   - Results shows an action only where the policy allows it, which means both
 *     the right AND the lifecycle state.
 */
class AssessmentWorkspaceHubTest extends TestCase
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

    private function url(string $hub): string
    {
        return $this->tenantUrl($this->tenant, 'admin/assessment/'.$hub);
    }

    private function make(string $name, AssessmentStatus $status): Assessment
    {
        return Assessment::create(['name' => $name, 'status' => $status->value]);
    }

    // ── All four render and are gated ────────────────────────────────────────

    public function test_all_four_hubs_render(): void
    {
        foreach ([
            'marks'     => 'Marks &amp; Evaluation',
            'results'   => 'Results',
            'reports'   => 'Reports',
            'analytics' => 'Analytics',
        ] as $hub => $heading) {
            $this->actingAs($this->admin)->get($this->url($hub))
                ->assertOk()
                ->assertSee($heading, false);
        }
    }

    public function test_the_hub_routes_are_not_swallowed_by_the_id_route(): void
    {
        // {assessment} is digit-constrained, so 'marks', 'results', 'reports'
        // and 'analytics' must each reach their own controller rather than 404
        // as a missing assessment.
        foreach (['marks', 'results', 'reports', 'analytics'] as $hub) {
            $this->actingAs($this->admin)->get($this->url($hub))->assertOk();
        }
    }

    public function test_staff_without_exam_permission_cannot_open_any_hub(): void
    {
        $outsider = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'librarian', 'permissions' => [],
        ]);

        foreach (['marks', 'results', 'reports', 'analytics'] as $hub) {
            $response = $this->actingAs($outsider)->get($this->url($hub));
            $this->assertContains($response->status(), [403, 302], "hub {$hub} was not gated");
        }
    }

    public function test_a_guest_cannot_open_any_hub(): void
    {
        foreach (['marks', 'results', 'reports', 'analytics'] as $hub) {
            $this->get($this->url($hub))->assertRedirect();
        }
    }

    // ── Marks & Evaluation ───────────────────────────────────────────────────

    public function test_marks_lists_only_assessments_still_open_for_entry(): void
    {
        $this->make('Open draft', AssessmentStatus::Draft);
        $this->make('Recalculable', AssessmentStatus::Calculated);
        $this->make('Locked published', AssessmentStatus::Published);
        $this->make('Locked verified', AssessmentStatus::Verified);

        $this->actingAs($this->admin)->get($this->url('marks'))
            ->assertOk()
            ->assertSee('Open draft')
            ->assertSee('Recalculable')
            // A locked assessment is not work anybody can do.
            ->assertDontSee('Locked published')
            ->assertDontSee('Locked verified');
    }

    public function test_marks_calls_an_untouched_subject_not_started_rather_than_zero_percent(): void
    {
        $assessment = $this->make('Term 1', AssessmentStatus::Draft);
        AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);

        // No entry rows at all: nobody has opened this subject yet.
        $this->actingAs($this->admin)->get($this->url('marks'))
            ->assertOk()
            ->assertSee('not started');
    }

    public function test_marks_reports_progress_once_entry_has_started(): void
    {
        $assessment = $this->make('Term 1', AssessmentStatus::Draft);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => 7]);

        $subject = AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);

        $entries = app(EntryService::class);
        $one = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => 7]);
        $two = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => 7]);

        $entries->record($subject, $one->id, 60.0, EntryStatus::Entered, $this->admin);
        $entries->record($subject, $two->id, null, EntryStatus::NotEntered, $this->admin);

        $this->actingAs($this->admin)->get($this->url('marks'))
            ->assertOk()
            ->assertSee('1/2')
            ->assertDontSee('not started');
    }

    public function test_marks_can_be_filtered_by_name(): void
    {
        $this->make('First Terminal', AssessmentStatus::Draft);
        $this->make('Second Terminal', AssessmentStatus::Draft);

        $this->actingAs($this->admin)->get($this->url('marks').'?q=First')
            ->assertOk()
            ->assertSee('First Terminal')
            ->assertDontSee('Second Terminal');
    }

    // ── Results ──────────────────────────────────────────────────────────────

    public function test_results_groups_assessments_by_lifecycle_stage(): void
    {
        $this->make('Still entering', AssessmentStatus::Draft);
        $this->make('Needs checking', AssessmentStatus::Calculated);
        $this->make('Needs approval', AssessmentStatus::Verified);

        $this->actingAs($this->admin)->get($this->url('results'))
            ->assertOk()
            ->assertSee('Being entered')
            ->assertSee('Awaiting verification')
            ->assertSee('Awaiting approval')
            ->assertSee('Still entering')
            ->assertSee('Needs checking')
            ->assertSee('Needs approval');
    }

    public function test_results_offers_verify_to_an_authority_on_a_calculated_assessment(): void
    {
        $this->make('Ready to check', AssessmentStatus::Calculated);

        $this->actingAs($this->admin)->get($this->url('results'))
            ->assertOk()
            ->assertSee('Verify');
    }

    public function test_results_hides_the_publish_action_from_a_teacher(): void
    {
        // An approved assessment is publishable — by the authority tier only.
        $this->make('Approved paper', AssessmentStatus::Approved);

        $teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams'],
        ]);

        $response = $this->actingAs($teacher)->get($this->url('results'))->assertOk();

        // The teacher sees the queue — publication is not theirs to press.
        $response->assertSee('Approved paper');
        $response->assertDontSee('>Publish<', false);
        $response->assertSee('Nothing here is waiting on you');
    }

    public function test_results_does_not_offer_an_action_that_the_state_forbids(): void
    {
        // Draft cannot be verified even by an admin: permission AND state.
        $this->make('Only a draft', AssessmentStatus::Draft);

        $this->actingAs($this->admin)->get($this->url('results'))
            ->assertOk()
            ->assertSee('Only a draft')
            ->assertDontSee('>Verify<', false);
    }

    // ── Reports ──────────────────────────────────────────────────────────────

    public function test_reports_lists_only_published_assessments(): void
    {
        $this->make('Released', AssessmentStatus::Published);
        $this->make('Not released', AssessmentStatus::Approved);

        $this->actingAs($this->admin)->get($this->url('reports'))
            ->assertOk()
            ->assertSee('Released')
            // A marksheet from an unreleased result would contradict what the
            // school has actually issued.
            ->assertDontSee('Not released');
    }

    public function test_reports_finds_a_student_by_admission_number(): void
    {
        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => 'Sita', 'last_name' => 'Rai',
            'admission_number' => 'ADM-4471', 'class_id' => 7,
        ]);

        $this->actingAs($this->admin)->get($this->url('reports').'?student=ADM-4471')
            ->assertOk()
            ->assertSee('Sita')
            ->assertSee(route('admin.assessment.transcript', $student->id), false);
    }

    public function test_reports_search_does_not_return_staff(): void
    {
        $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'name' => 'Hariprasad', 'staff_role' => 'teacher',
        ]);

        $this->actingAs($this->admin)->get($this->url('reports').'?student=Hariprasad')
            ->assertOk()
            ->assertSee('No student matched');
    }

    // ── Analytics ────────────────────────────────────────────────────────────

    public function test_analytics_excludes_drafts(): void
    {
        $this->make('Half typed', AssessmentStatus::Draft);
        $this->make('Computed', AssessmentStatus::Calculated);

        $this->actingAs($this->admin)->get($this->url('analytics'))
            ->assertOk()
            ->assertSee('Computed')
            // Marks still being typed are not findings.
            ->assertDontSee('Half typed');
    }

    public function test_analytics_shows_the_result_count_per_assessment(): void
    {
        $assessment = $this->make('Computed', AssessmentStatus::Calculated);
        $student = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => 7]);

        AssessmentResult::create([
            'assessment_id' => $assessment->id,
            'student_id'    => $student->id,
            'percentage'    => 72.5,
        ]);

        $this->actingAs($this->admin)->get($this->url('analytics'))
            ->assertOk()
            ->assertSee('1 result(s)');
    }

    // ── Tenant isolation ─────────────────────────────────────────────────────

    public function test_another_school_sees_none_of_this_schools_assessments(): void
    {
        $this->make('Alpha Annual', AssessmentStatus::Published);
        $this->make('Alpha Draft', AssessmentStatus::Draft);

        $beta      = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        foreach (['marks', 'results', 'reports', 'analytics'] as $hub) {
            $this->actingAs($betaAdmin)
                ->get($this->tenantUrl($beta, 'admin/assessment/'.$hub))
                ->assertOk()
                ->assertDontSee('Alpha Annual')
                ->assertDontSee('Alpha Draft');
        }
    }
}
