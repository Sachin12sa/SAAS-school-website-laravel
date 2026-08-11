<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\Cas\CasAssessment;
use App\Models\Cas\CurriculumUnit;
use App\Models\Cas\LearningOutcome;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\CalculationService;
use App\Services\Assessment\EvaluationResultBridge;
use App\Services\Assessment\RankingService;
use App\Services\Assessment\ReportService;
use App\Services\Assessment\ResultGovernanceService;
use App\Services\Cas\CasResultService;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * CAS/Evaluation through the shared V2 pipeline.
 *
 * The point of the unification: an evaluation assessment gets its numbers from
 * indicator ratings, then flows through the SAME governance, versioning,
 * marksheet and published-only API as an examination. No parallel result
 * architecture.
 *
 * The CDC arithmetic itself is pinned by CasRegressionTest — these tests check
 * that the bridge carries it faithfully and adds nothing of its own.
 */
class EvaluationPipelineTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $student;
    private Assessment $assessment;
    private AssessmentSubject $subject;
    private CurriculumUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin   = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 4, 'section_id' => 1, 'roll_number' => 1,
        ]);

        $scale = GradeScale::create(['name' => 'CAS Scale', 'is_default' => true]);
        foreach ([['A', 4.0, 75, 100], ['B', 3.0, 50, 74.99], ['C', 2.0, 0, 49.99]] as [$n, $gp, $f, $t]) {
            MarksGradeModel::create([
                'grade_scale_id' => $scale->id, 'name' => $n, 'grade_point' => $gp,
                'percent_from' => $f, 'percent_to' => $t, 'remarks' => $n,
            ]);
        }

        $this->assessment = Assessment::create([
            'name' => 'CAS 2083',
            'type' => AssessmentType::Cas->value,
            'academic_session_id' => 1,
        ]);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 4]);
        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);

        $this->unit = CurriculumUnit::create([
            'class_id' => 4, 'subject_id' => 1, 'title' => 'Unit 1',
            'source' => 'cdc', 'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function rate(int $rating, ?int $support = null, ?User $for = null): void
    {
        $outcome = LearningOutcome::create([
            'curriculum_unit_id' => $this->unit->id,
            'description'        => 'Indicator',
            'is_active'          => true,
        ]);

        CasAssessment::create([
            'academic_session_id' => 1,
            'student_id'          => ($for ?? $this->student)->id,
            'learning_outcome_id' => $outcome->id,
            'regular_rating'      => $rating,
            'support_rating'      => $support,
        ]);
    }

    private function calculator(): CalculationService
    {
        return new CalculationService(
            new GradingService(),
            new EvaluationResultBridge(new CasResultService(new GradingService())),
            app(\App\Services\Assessment\CombinedAssessmentService::class),
        );
    }

    private function governance(): ResultGovernanceService
    {
        return new ResultGovernanceService($this->calculator(), new RankingService(), new AuditService());
    }

    // ── The bridge carries the CDC arithmetic faithfully ────────────────────

    public function test_evaluation_results_land_in_the_v2_tables(): void
    {
        $this->rate(4);
        $this->rate(2);   // 6 of 8 → 75%

        $out = $this->calculator()->calculate($this->assessment);

        $this->assertSame(1, $out['students']);

        $subjectResult = AssessmentSubjectResult::where('student_id', $this->student->id)->firstOrFail();
        $this->assertEquals(75.0, (float) $subjectResult->percentage, 'the CDC percentage, unchanged');
        $this->assertSame('A', $subjectResult->grade);
        $this->assertEquals(6.0, (float) $subjectResult->obtained, 'the rating sum');
        $this->assertEquals(8.0, (float) $subjectResult->full_marks, 'maxLevel x indicators assessed');

        $overall = AssessmentResult::where('student_id', $this->student->id)->firstOrFail();
        $this->assertEquals(75.0, (float) $overall->percentage);
        $this->assertSame('A', $overall->grade);
    }

    public function test_the_support_rating_still_supersedes_through_the_bridge(): void
    {
        $this->rate(1, support: 4);

        $this->calculator()->calculate($this->assessment);

        $this->assertEquals(
            100.0,
            (float) AssessmentSubjectResult::where('student_id', $this->student->id)->first()->percentage,
            'remedial re-assessment must survive the bridge'
        );
    }

    public function test_an_unrated_student_is_skipped_rather_than_scored_zero(): void
    {
        $unrated = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 4, 'roll_number' => 2,
        ]);
        $this->rate(4);

        $this->calculator()->calculate($this->assessment);

        $this->assertNotNull(AssessmentResult::where('student_id', $this->student->id)->first());
        $this->assertNull(
            AssessmentResult::where('student_id', $unrated->id)->first(),
            'a child nobody has assessed yet must not appear as 0%'
        );
    }

    // ── Evaluation is not a pass/fail judgement ─────────────────────────────

    public function test_evaluation_carries_no_pass_verdict_without_a_pass_rule(): void
    {
        $this->rate(1);   // the lowest possible rating

        $this->calculator()->calculate($this->assessment);

        $this->assertNull(
            AssessmentResult::where('student_id', $this->student->id)->first()->is_pass,
            'an evaluation states achievement; it does not fail a child by default'
        );
        $this->assertNull(AssessmentSubjectResult::where('student_id', $this->student->id)->first()->is_pass);
    }

    // ── The whole downstream pipeline works unchanged ───────────────────────

    public function test_an_evaluation_flows_through_governance_to_publication(): void
    {
        $this->rate(4);

        $gov = $this->governance();
        $gov->calculate($this->assessment, $this->admin);
        $this->assertSame(AssessmentStatus::Calculated, $this->assessment->fresh()->status);

        $gov->verify($this->assessment->fresh(), $this->admin);
        $gov->approve($this->assessment->fresh(), $this->admin);
        $gov->publish($this->assessment->fresh(), $this->admin);

        $this->assertSame(AssessmentStatus::Published, $this->assessment->fresh()->status);
    }

    public function test_an_evaluation_produces_a_versioned_marksheet(): void
    {
        $this->rate(4);
        $this->rate(3);   // 7 of 8 → 87.5%

        $gov = $this->governance();
        $gov->calculate($this->assessment, $this->admin);
        $gov->verify($this->assessment->fresh(), $this->admin);
        $gov->approve($this->assessment->fresh(), $this->admin);
        $gov->publish($this->assessment->fresh(), $this->admin);

        $sheet = (new ReportService())->classMarksheet($this->assessment->fresh());

        $this->assertTrue($sheet['final'], 'the same frozen-version machinery applies');
        $this->assertSame(1, $sheet['version']);

        $row = $sheet['rows']->first();
        $this->assertEquals(87.5, (float) $row['percentage']);
        $this->assertCount(1, $row['subjects']);
    }

    public function test_evaluation_results_are_invisible_until_published(): void
    {
        $this->rate(4);
        $this->calculator()->calculate($this->assessment);

        // Calculated, not published — the family API must not see it.
        $this->assertSame(0, Assessment::published()->count());

        $this->assessment->update(['status' => AssessmentStatus::Published->value]);
        $this->assertSame(1, Assessment::published()->count());
    }

    public function test_recalculating_an_evaluation_converges(): void
    {
        $this->rate(2);
        $this->calculator()->calculate($this->assessment);
        $this->assertEquals(50.0, (float) AssessmentResult::first()->percentage);

        // A teacher re-assesses after remedial support.
        CasAssessment::first()->update(['support_rating' => 4]);
        $this->calculator()->calculate($this->assessment);

        $this->assertSame(1, AssessmentResult::count(), 'upsert, not duplicate');
        $this->assertEquals(100.0, (float) AssessmentResult::first()->percentage);
    }

    // ── Examination types are untouched by the bridge ───────────────────────

    public function test_an_examination_still_reads_marks_entries(): void
    {
        $exam = Assessment::create([
            'name' => 'Terminal', 'type' => AssessmentType::Examination->value,
        ]);
        AssessmentScope::create(['assessment_id' => $exam->id, 'class_id' => 4]);
        AssessmentSubject::create([
            'assessment_id' => $exam->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);

        // No marks entries exist, so an examination yields nothing — it must
        // NOT wander into the CAS ratings that happen to exist for this class.
        $this->rate(4);

        $out = $this->calculator()->calculate($exam);

        $this->assertSame(0, $out['students'], 'the bridge only handles indicator types');
        $this->assertSame(0, AssessmentResult::where('assessment_id', $exam->id)->count());
    }
}
