<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentAudit;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\CalculationService;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\RankingService;
use App\Services\Assessment\ReportService;
use App\Services\Assessment\ResultGovernanceService;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Marksheets.
 *
 * The one thing that matters here: a report reads the frozen version, not the
 * live tables. If it recomputed, a school revising its grade scale would
 * silently change every marksheet it had already handed out.
 */
class AssessmentReportTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private ReportService $reports;
    private ResultGovernanceService $gov;
    private EntryService $entries;
    private Assessment $assessment;
    private AssessmentComponent $theory;
    private User $admin;
    private User $student;
    private GradeScale $scale;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->reports = new ReportService();
        $this->entries = new EntryService();
        $this->gov     = new ResultGovernanceService(
            new CalculationService(new GradingService(), app(\App\Services\Assessment\EvaluationResultBridge::class), app(\App\Services\Assessment\CombinedAssessmentService::class)),
            new RankingService(),
            new AuditService(),
        );

        $this->admin   = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1,
        ]);

        $this->scale = GradeScale::create(['name' => 'Scale', 'is_default' => true]);
        MarksGradeModel::create([
            'grade_scale_id' => $this->scale->id, 'name' => 'A', 'grade_point' => 3.6,
            'percent_from' => 60, 'percent_to' => 100,
        ]);
        MarksGradeModel::create([
            'grade_scale_id' => $this->scale->id, 'name' => 'C', 'grade_point' => 2.0,
            'percent_from' => 35, 'percent_to' => 59.99,
        ]);

        $this->assessment = Assessment::create([
            'name' => 'First Terminal', 'grading_system_id' => $this->scale->id,
        ]);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        $this->theory = AssessmentComponent::create([
            'assessment_subject_id' => $subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 100,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function publishWith(float $mark): void
    {
        $this->entries->record($this->theory, $this->student->id, $mark, EntryStatus::Entered, $this->admin);
        $this->gov->calculate($this->assessment, $this->admin);
        $this->gov->verify($this->assessment->fresh(), $this->admin);
        $this->gov->approve($this->assessment->fresh(), $this->admin);
        $this->gov->publish($this->assessment->fresh(), $this->admin);
    }

    // ── Provisional vs final ────────────────────────────────────────────────

    public function test_before_publication_a_marksheet_is_flagged_provisional(): void
    {
        $this->entries->record($this->theory, $this->student->id, 80.0, EntryStatus::Entered, $this->admin);
        $this->gov->calculate($this->assessment, $this->admin);

        $sheet = $this->reports->classMarksheet($this->assessment->fresh());

        $this->assertFalse($sheet['final'], 'unpublished results are not a marksheet');
        $this->assertNull($sheet['version']);
        $this->assertCount(1, $sheet['rows']);
    }

    public function test_after_publication_the_marksheet_is_final_and_versioned(): void
    {
        $this->publishWith(80.0);

        $sheet = $this->reports->classMarksheet($this->assessment->fresh());

        $this->assertTrue($sheet['final']);
        $this->assertSame(1, $sheet['version']);
        $this->assertNotNull($sheet['issued_at']);
    }

    // ── Reports read the frozen version ─────────────────────────────────────

    public function test_a_marksheet_carries_subject_detail_from_the_frozen_version(): void
    {
        $this->publishWith(80.0);

        $row = $this->reports->classMarksheet($this->assessment->fresh())['rows']->first();

        $this->assertSame($this->student->id, $row['student_id']);
        $this->assertCount(1, $row['subjects']);
        $this->assertEquals(80.0, (float) $row['subjects'][0]['obtained']);
        $this->assertSame('A', $row['subjects'][0]['grade']);
    }

    public function test_a_reprint_is_unaffected_by_a_later_grade_scale_change(): void
    {
        $this->publishWith(80.0);

        $before = $this->reports->classMarksheet($this->assessment->fresh())['rows']->first();
        $this->assertSame('A', $before['grade']);

        // The school revises its scale for next year. Publication locked the
        // old one, so the revision has to be a new version — and the issued
        // marksheet must be untouched by it.
        $v2 = $this->scale->fresh()->newVersion();
        MarksGradeModel::where('grade_scale_id', $v2->id)->delete();
        MarksGradeModel::create([
            'grade_scale_id' => $v2->id, 'name' => 'B', 'grade_point' => 2.8,
            'percent_from' => 0, 'percent_to' => 100,
        ]);

        $after = $this->reports->classMarksheet($this->assessment->fresh())['rows']->first();

        $this->assertSame('A', $after['grade'], 'an issued marksheet must never be re-graded retroactively');
        $this->assertEquals(80.0, (float) $after['subjects'][0]['obtained']);
    }

    public function test_a_correction_makes_the_marksheet_show_the_new_figures(): void
    {
        $this->publishWith(50.0);
        $this->assertSame('C', $this->reports->classMarksheet($this->assessment->fresh())['rows']->first()['grade']);

        $this->entries->record($this->theory, $this->student->id, 90.0, EntryStatus::Entered, $this->admin);
        $this->gov->correct($this->assessment->fresh(), 'Re-totalled', $this->admin);

        $sheet = $this->reports->classMarksheet($this->assessment->fresh());

        $this->assertSame(2, $sheet['version'], 'the current version is the corrected one');
        $this->assertSame('A', $sheet['rows']->first()['grade']);
    }

    // ── One student ─────────────────────────────────────────────────────────

    public function test_a_single_student_marksheet_can_be_produced(): void
    {
        $this->publishWith(80.0);

        $sheet = $this->reports->studentMarksheet($this->assessment->fresh(), $this->student->id);

        $this->assertTrue($sheet['final']);
        $this->assertSame($this->student->id, $sheet['row']['student_id']);
    }

    // ── HTTP ────────────────────────────────────────────────────────────────

    public function test_the_marksheet_page_renders_and_records_an_issue(): void
    {
        $this->publishWith(80.0);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/marksheet'))
            ->assertOk()
            ->assertSee('Marksheet')
            ->assertSee($this->student->name);

        $this->assertSame(
            1,
            AssessmentAudit::where('action', 'report_issue')->count(),
            'issuing a final marksheet must be auditable'
        );
    }

    public function test_a_provisional_preview_is_not_recorded_as_an_issued_report(): void
    {
        $this->entries->record($this->theory, $this->student->id, 80.0, EntryStatus::Entered, $this->admin);
        $this->gov->calculate($this->assessment, $this->admin);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/marksheet'))
            ->assertOk()
            ->assertSee('Provisional');

        $this->assertSame(0, AssessmentAudit::where('action', 'report_issue')->count());
    }

    public function test_marksheets_404_when_there_are_no_results(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/marksheet'))
            ->assertNotFound();
    }
}
