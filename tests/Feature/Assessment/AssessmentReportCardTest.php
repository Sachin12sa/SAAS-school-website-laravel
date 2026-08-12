<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\MarksheetTemplate;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\ReportCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Branded report cards on V2 results.
 *
 * V2 could produce a marksheet, but only as a plain table — which is why V1
 * could not retire: a school cannot hand a plain table to a parent. The Report
 * Card Builder is reused rather than rebuilt, so designs a school already made
 * survive the engine change; what changes is that the numbers come from the
 * FROZEN ResultVersion instead of being recomputed at print time.
 */
class AssessmentReportCardTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $student;
    private Assessment $assessment;
    private AssessmentSubject $maths;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $now = now();

        $classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '7', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Maths',
            'theory_full_marks' => 100, 'theory_pass_marks' => 35,
            'practical_full_marks' => 0, 'practical_pass_marks' => 0,
            'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => 'Sita', 'last_name' => 'Rai',
            'class_id' => $classId, 'roll_number' => 1, 'admission_number' => 'ADM-1',
        ]);

        $this->assessment = Assessment::create([
            'name' => 'Annual 2082', 'status' => AssessmentStatus::Draft->value,
        ]);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => $classId]);

        $this->maths = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => $subjectId, 'full_marks' => 100,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function template(array $overrides = []): MarksheetTemplate
    {
        return MarksheetTemplate::create(array_merge([
            'name'           => 'Standard Card',
            'page_layout'    => 'a4_portrait',
            'photo_style'    => 'square',
            'photo_size'     => 90,
            'top_space'      => 30, 'bottom_space' => 30, 'left_space' => 30, 'right_space' => 30,
            'header_content' => '<h2>{institute_name}</h2><p>{name} — Roll {roll} — {exam_name}</p>',
            'footer_content' => '<p>Result: {result} · {percentage} · Printed {print_date}</p>',
            'status'         => true,
            'created_by'     => $this->admin->id,
        ], $overrides));
    }

    /** @param bool|null $isPass null = this school has no pass concept */
    private function seedResult(?bool $isPass, array $overrides = []): void
    {
        AssessmentResult::create(array_merge([
            'assessment_id'    => $this->assessment->id,
            'student_id'       => $this->student->id,
            'total_obtained'   => 82,
            'total_full_marks' => 100,
            'percentage'       => 82.0,
            'grade'            => 'A',
            'is_pass'          => $isPass,
        ], $overrides));

        AssessmentSubjectResult::create(array_merge([
            'assessment_id'         => $this->assessment->id,
            'assessment_subject_id' => $this->maths->id,
            'student_id'            => $this->student->id,
            'obtained'              => 82,
            'full_marks'            => 100,
            'percentage'            => 82.0,
            'grade'                 => 'A',
            'is_pass'               => $isPass,
            'status'                => 'entered',
        ], $overrides['subject'] ?? []));
    }

    private function url(array $query = []): string
    {
        return $this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/report-card')
            .($query ? '?'.http_build_query($query) : '');
    }

    // ── The document ─────────────────────────────────────────────────────────

    public function test_a_report_card_renders_with_the_schools_branding(): void
    {
        $this->template();
        $this->seedResult(true);

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('Annual 2082')
            ->assertSee('Sita')
            ->assertSee('Maths');
    }

    public function test_template_tokens_are_substituted(): void
    {
        $this->template();
        $this->seedResult(true);

        $response = $this->actingAs($this->admin)->get($this->url())->assertOk();

        $response->assertSee('Roll 1');
        $response->assertSee('PASS');
        // No unresolved token may ever reach a document a parent receives.
        $response->assertDontSee('{name}', false);
        $response->assertDontSee('{result}', false);
        $response->assertDontSee('{institute_name}', false);
    }

    public function test_an_unknown_token_is_dropped_rather_than_printed(): void
    {
        $this->template(['header_content' => '<p>{name} {not_a_real_token}</p>']);
        $this->seedResult(true);

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertDontSee('{not_a_real_token}', false);
    }

    public function test_scripts_in_a_template_do_not_survive(): void
    {
        // Templates are school-authored HTML. Layout tags only.
        $this->template(['header_content' => '<p>Hi {name}</p><script>alert(1)</script>']);
        $this->seedResult(true);

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    // ── Optional means null, on paper too ────────────────────────────────────

    public function test_a_school_with_no_pass_rule_does_not_get_fail_printed(): void
    {
        $this->template();
        $this->seedResult(null);

        $response = $this->actingAs($this->admin)->get($this->url())->assertOk();

        // The same rule as the portal: null is not failure.
        $response->assertDontSee('FAIL');
        $response->assertSee('this assessment has no pass/fail');
    }

    public function test_an_absent_subject_prints_a_dash_not_a_zero(): void
    {
        $this->template();
        $this->seedResult(false, ['subject' => [
            'obtained' => null, 'percentage' => null, 'grade' => null,
            'is_pass' => null, 'status' => 'absent',
        ]]);

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('Absent');
    }

    public function test_gpa_is_omitted_when_the_school_produced_none(): void
    {
        $this->template(['footer_content' => '<p>GPA: {gpa}</p>']);
        $this->seedResult(true);   // gpa null

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            // Printing "0.00" would invent a figure the school never computed.
            ->assertDontSee('GPA: 0.00');
    }

    // ── Provisional vs issued ────────────────────────────────────────────────

    public function test_an_unpublished_card_is_marked_provisional(): void
    {
        $this->template();
        $this->seedResult(true);

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('PROVISIONAL');
    }

    public function test_a_provisional_card_is_not_recorded_as_issued(): void
    {
        $this->template();
        $this->seedResult(true);

        $this->actingAs($this->admin)->get($this->url())->assertOk();

        $this->assertDatabaseMissing('assessment_audits', [
            'assessment_id' => $this->assessment->id,
            'entity_type'   => 'report_card',
        ]);
    }

    public function test_the_card_reads_the_frozen_version_after_publication(): void
    {
        $this->template();
        $this->seedResult(true);

        // Publish through governance so a version is frozen.
        $gov = app(\App\Services\Assessment\ResultGovernanceService::class);
        $this->assessment->forceFill(['status' => AssessmentStatus::Approved->value])->save();
        $gov->publish($this->assessment->fresh(), $this->admin);

        $response = $this->actingAs($this->admin)->get($this->url())->assertOk();

        $response->assertDontSee('PROVISIONAL');

        // Issuing the real document is audited — a school must be able to
        // answer "when was this card produced, and by whom".
        $this->assertDatabaseHas('assessment_audits', [
            'assessment_id' => $this->assessment->id,
            'entity_type'   => 'report_card',
        ]);
    }

    // ── Guards ───────────────────────────────────────────────────────────────

    public function test_printing_without_a_design_says_so_instead_of_failing(): void
    {
        $this->seedResult(true);

        $this->actingAs($this->admin)->get($this->url())
            ->assertRedirect()
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'No report card design'));
    }

    public function test_printing_with_no_results_says_so(): void
    {
        $this->template();

        $this->actingAs($this->admin)->get($this->url())
            ->assertRedirect()
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'No results to print'));
    }

    public function test_a_single_student_can_be_printed(): void
    {
        $this->template();
        $this->seedResult(true);

        $other = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => 'Hari', 'class_id' => $this->student->class_id, 'roll_number' => 2,
        ]);
        AssessmentResult::create([
            'assessment_id' => $this->assessment->id, 'student_id' => $other->id,
            'total_obtained' => 50, 'total_full_marks' => 100, 'percentage' => 50.0, 'is_pass' => true,
        ]);

        $this->actingAs($this->admin)->get($this->url(['students' => [$this->student->id]]))
            ->assertOk()
            ->assertSee('Sita')
            ->assertDontSee('Hari');
    }

    public function test_staff_without_exam_permission_cannot_print(): void
    {
        $this->template();
        $this->seedResult(true);

        $outsider = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'librarian', 'permissions' => [],
        ]);

        $response = $this->actingAs($outsider)->get($this->url());
        $this->assertContains($response->status(), [403, 302]);
    }

    public function test_another_school_cannot_print_this_assessment(): void
    {
        $this->template();
        $this->seedResult(true);

        $beta = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $response = $this->actingAs($betaAdmin)
            ->get($this->tenantUrl($beta, 'admin/assessment/'.$this->assessment->id.'/report-card'));

        $this->assertContains($response->status(), [403, 404, 302]);
    }

    // ── The builder's V2 home ────────────────────────────────────────────────

    public function test_the_builder_opens_inside_setup(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/setup/report-templates'))
            ->assertOk()
            ->assertSee('Report Card Builder');
    }

    public function test_setup_lists_the_designs(): void
    {
        $this->template();

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/setup'))
            ->assertOk()
            ->assertSee('Report card designs')
            ->assertSee('Standard Card');
    }

    public function test_the_service_returns_one_card_per_student(): void
    {
        $this->template();
        $this->seedResult(true);

        $payload = app(ReportCardService::class)->build($this->assessment, MarksheetTemplate::first());

        $this->assertCount(1, $payload['cards']);
        $this->assertFalse($payload['final']);
        $this->assertStringContainsString('Sita', $payload['cards']->first()['headerHtml']);
    }
}
