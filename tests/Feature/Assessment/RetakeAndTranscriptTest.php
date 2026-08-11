<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\Assessment\PassCondition;
use App\Models\Assessment\PassRule;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\RetakeException;
use App\Services\Assessment\RetakeService;
use App\Services\Assessment\TranscriptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Supplementary/improvement sittings and the transcript.
 *
 * The behaviour that matters: a retake never overwrites the original, a capped
 * supplementary cannot out-score the cohort who passed first time, and the
 * transcript shows both sittings while counting only the official one.
 */
class RetakeAndTranscriptTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private RetakeService $svc;
    private User $admin;
    private User $failed;
    private User $passed;
    private Assessment $original;
    private AssessmentSubject $maths;
    private GradeScale $scale;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->svc   = new RetakeService();
        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->failed = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1,
        ]);
        $this->passed = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 2,
        ]);

        $this->scale = GradeScale::create(['name' => 'Scale', 'is_default' => true]);
        foreach ([['A', 4.0, 70, 100], ['B', 3.0, 35, 69.99], ['C', 1.0, 0, 34.99]] as [$n, $gp, $f, $t]) {
            MarksGradeModel::create([
                'grade_scale_id' => $this->scale->id, 'name' => $n, 'grade_point' => $gp,
                'percent_from' => $f, 'percent_to' => $t, 'remarks' => $n,
            ]);
        }

        $passRule = PassRule::create(['name' => 'Total 35']);
        PassCondition::create([
            'pass_rule_id' => $passRule->id, 'target' => 'total',
            'value' => 35, 'value_type' => 'percent',
        ]);

        $this->original = Assessment::create([
            'name' => 'Annual 2082',
            'status' => AssessmentStatus::Published->value,
            'grading_system_id' => $this->scale->id,
            'pass_rule_id' => $passRule->id,
        ]);
        AssessmentScope::create(['assessment_id' => $this->original->id, 'class_id' => 7]);

        $this->maths = AssessmentSubject::create([
            'assessment_id' => $this->original->id, 'subject_id' => 1,
            'full_marks' => 100, 'pass_marks' => 35,
        ]);
        AssessmentComponent::create([
            'assessment_subject_id' => $this->maths->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 100,
        ]);

        $this->seedResult($this->failed, 20.0, false);
        $this->seedResult($this->passed, 80.0, true);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function seedResult(User $student, float $pct, bool $pass, ?Assessment $on = null): AssessmentResult
    {
        $assessment = $on ?? $this->original;

        // Some fixtures (a bare draft) carry no subjects — an overall result
        // alone is enough for those cases.
        if ($subject = $assessment->subjects()->first()) {
            AssessmentSubjectResult::create([
                'assessment_id'         => $assessment->id,
                'assessment_subject_id' => $subject->id,
                'student_id'            => $student->id,
                'obtained'              => $pct, 'full_marks' => 100, 'percentage' => $pct,
                'grade'                 => $pass ? 'A' : 'C', 'is_pass' => $pass, 'status' => 'entered',
            ]);
        }

        return AssessmentResult::create([
            'assessment_id' => $assessment->id, 'student_id' => $student->id, 'class_id' => 7,
            'percentage' => $pct, 'total_obtained' => $pct, 'total_full_marks' => 100,
            'grade' => $pass ? 'A' : 'C', 'is_pass' => $pass,
        ]);
    }

    // ── Creating a retake ───────────────────────────────────────────────────

    public function test_a_retake_inherits_subjects_components_and_rules(): void
    {
        $retake = $this->svc->create($this->original, RetakeService::KIND_SUPPLEMENTARY, actor: $this->admin);

        $this->assertSame($this->original->id, (int) $retake->parent_assessment_id);
        $this->assertSame(RetakeService::KIND_SUPPLEMENTARY, $retake->retake_kind);
        $this->assertSame(RetakeService::POLICY_CAPPED, $retake->retake_policy, 'supplementary defaults to capped');

        $this->assertSame(1, $retake->subjects()->count());
        $this->assertSame(1, $retake->subjects()->first()->components()->count());
        $this->assertSame(1, $retake->scopes()->count());
        $this->assertSame($this->original->pass_rule_id, $retake->pass_rule_id, 'same paper, same rules');
        $this->assertSame($this->original->grading_system_id, $retake->grading_system_id);
    }

    public function test_a_retake_does_not_inherit_ranking(): void
    {
        $rankingRule = \App\Models\Assessment\RankingRule::create(['name' => 'Class rank']);
        $this->original->update(['ranking_rule_id' => $rankingRule->id]);

        $retake = $this->svc->create($this->original->fresh(), actor: $this->admin);

        $this->assertNull(
            $retake->ranking_rule_id,
            'ranking a handful of resitting students is meaningless'
        );
    }

    public function test_a_retake_requires_a_published_parent(): void
    {
        $this->original->update(['status' => AssessmentStatus::Calculated->value]);

        $this->expectException(RetakeException::class);
        $this->expectExceptionMessage('published');

        $this->svc->create($this->original->fresh(), actor: $this->admin);
    }

    public function test_a_retake_cannot_itself_be_retaken(): void
    {
        $retake = $this->svc->create($this->original, actor: $this->admin);
        $retake->update(['status' => AssessmentStatus::Published->value]);

        $this->expectException(RetakeException::class);
        $this->svc->create($retake->fresh(), actor: $this->admin);
    }

    // ── Eligibility ─────────────────────────────────────────────────────────

    public function test_a_supplementary_lists_only_failing_students(): void
    {
        $retake = $this->svc->create($this->original, RetakeService::KIND_SUPPLEMENTARY, actor: $this->admin);

        $eligible = $this->svc->eligible($retake->fresh());

        $this->assertCount(1, $eligible);
        $this->assertSame($this->failed->id, $eligible->first()['student']->id);
    }

    public function test_a_supplementary_lists_only_the_subjects_a_student_failed(): void
    {
        // A second subject the student passed — they must not resit it.
        $english = AssessmentSubject::create([
            'assessment_id' => $this->original->id, 'subject_id' => 2, 'full_marks' => 100,
        ]);
        AssessmentSubjectResult::create([
            'assessment_id' => $this->original->id, 'assessment_subject_id' => $english->id,
            'student_id' => $this->failed->id, 'obtained' => 80, 'full_marks' => 100,
            'percentage' => 80, 'grade' => 'A', 'is_pass' => true, 'status' => 'entered',
        ]);

        $retake = $this->svc->create($this->original->fresh(), actor: $this->admin);
        $subjects = $this->svc->eligible($retake->fresh())->first()['subjects'];

        $this->assertCount(1, $subjects, 'nobody resits a paper they passed');
        $this->assertSame(1, (int) $subjects->first()->subject_id);
    }

    public function test_an_improvement_lists_passing_students(): void
    {
        $retake = $this->svc->create($this->original, RetakeService::KIND_IMPROVEMENT, actor: $this->admin);

        $eligible = $this->svc->eligible($retake->fresh());

        $this->assertCount(1, $eligible);
        $this->assertSame($this->passed->id, $eligible->first()['student']->id);
        $this->assertSame(RetakeService::POLICY_BEST_OF, $retake->retake_policy);
    }

    // ── Reconciliation ──────────────────────────────────────────────────────

    private function publishedRetakeWith(float $retakePct, string $kind = RetakeService::KIND_SUPPLEMENTARY, ?string $policy = null): Assessment
    {
        $retake = $this->svc->create($this->original, $kind, $policy, $this->admin);
        $this->seedResult($this->failed, $retakePct, true, $retake->fresh());
        $retake->update(['status' => AssessmentStatus::Published->value]);

        return $retake->fresh();
    }

    public function test_a_capped_supplementary_records_the_pass_mark_not_the_raw_score(): void
    {
        // The student scores 90 on the resit. Capped policy records 35 — a
        // supplementary exists so they can pass, not out-score the cohort.
        $retake = $this->publishedRetakeWith(90.0);

        $out = $this->svc->reconcile($retake);

        $this->assertSame(1, $out['reconciled']);
        $official = AssessmentResult::forAssessment($retake->id)
            ->where('student_id', $this->failed->id)->first();

        $this->assertEquals(35.0, (float) $official->percentage, 'capped at the pass mark');
        $this->assertTrue($official->is_pass);
        $this->assertTrue($official->is_retake_result);
    }

    public function test_the_original_is_marked_superseded_never_deleted(): void
    {
        $retake = $this->publishedRetakeWith(60.0);
        $this->svc->reconcile($retake);

        $original = AssessmentResult::forAssessment($this->original->id)
            ->where('student_id', $this->failed->id)->firstOrFail();

        $this->assertSame($retake->id, (int) $original->superseded_by_assessment_id);
        $this->assertEquals(20.0, (float) $original->percentage, 'the original figure survives untouched');
    }

    public function test_best_of_keeps_the_higher_attempt(): void
    {
        $retake = $this->publishedRetakeWith(15.0, RetakeService::KIND_SUPPLEMENTARY, RetakeService::POLICY_BEST_OF);

        $this->svc->reconcile($retake);

        $this->assertEquals(
            20.0,
            (float) AssessmentResult::forAssessment($retake->id)->where('student_id', $this->failed->id)->first()->percentage,
            'the original 20 beat the resit 15'
        );
    }

    public function test_latest_policy_simply_replaces(): void
    {
        $retake = $this->publishedRetakeWith(88.0, RetakeService::KIND_IMPROVEMENT, RetakeService::POLICY_LATEST);

        $this->svc->reconcile($retake);

        $this->assertEquals(
            88.0,
            (float) AssessmentResult::forAssessment($retake->id)->where('student_id', $this->failed->id)->first()->percentage
        );
    }

    public function test_an_unpublished_retake_cannot_be_reconciled(): void
    {
        $retake = $this->svc->create($this->original, actor: $this->admin);
        $this->seedResult($this->failed, 60.0, true, $retake->fresh());

        $this->expectException(RetakeException::class);
        $this->expectExceptionMessage('published');

        $this->svc->reconcile($retake->fresh());
    }

    // ── Transcript ──────────────────────────────────────────────────────────

    public function test_the_transcript_shows_only_published_assessments(): void
    {
        $draft = Assessment::create(['name' => 'Draft exam', 'status' => AssessmentStatus::Draft->value]);
        $this->seedResult($this->passed, 99.0, true, $draft);

        $transcript = (new TranscriptService())->forStudent($this->passed->id);

        $this->assertCount(1, $transcript['rows'], 'the draft must not appear');
        $this->assertSame($this->original->id, $transcript['rows']->first()['assessment']->id);
    }

    public function test_the_transcript_shows_both_sittings_and_marks_the_superseded_one(): void
    {
        $retake = $this->publishedRetakeWith(60.0);
        $this->svc->reconcile($retake);

        $transcript = (new TranscriptService())->forStudent($this->failed->id);

        $this->assertCount(2, $transcript['rows'], 'hiding a resit would misrepresent the record');

        $superseded = $transcript['rows']->firstWhere('superseded', true);
        $this->assertNotNull($superseded);
        $this->assertSame($this->original->id, $superseded['assessment']->id);

        $official = $transcript['rows']->firstWhere('is_retake', true);
        $this->assertSame('supplementary', $official['retake_kind']);
    }

    public function test_the_summary_counts_only_the_official_attempt(): void
    {
        $retake = $this->publishedRetakeWith(60.0);
        $this->svc->reconcile($retake);

        $summary = (new TranscriptService())->forStudent($this->failed->id)['summary'];

        $this->assertSame(1, $summary['assessments'], 'the superseded sitting is not counted twice');
        $this->assertEquals(35.0, $summary['average'], 'the capped official figure, not the failed 20');
    }

    public function test_the_transcript_gpa_is_null_when_the_school_produces_none(): void
    {
        $summary = (new TranscriptService())->forStudent($this->passed->id)['summary'];

        $this->assertNull($summary['gpa'], 'no GPA configured must not read as 0');
        $this->assertEquals(80.0, $summary['average']);
    }

    // ── HTTP ────────────────────────────────────────────────────────────────

    public function test_the_retake_and_transcript_pages_render(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->original->id.'/retake'))
            ->assertOk()->assertSee('Supplementary');

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/transcript/'.$this->passed->id))
            ->assertOk()->assertSee('Transcript')->assertSee('Annual 2082');
    }

    public function test_a_teacher_cannot_reconcile_a_retake(): void
    {
        $teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams', 'result'],
        ]);
        $retake = $this->publishedRetakeWith(90.0);

        $response = $this->actingAs($teacher)->post(
            $this->tenantUrl($this->tenant, 'admin/assessment/'.$retake->id.'/retake/reconcile')
        );

        $this->assertContains($response->status(), [403, 302]);
        $this->assertEquals(
            90.0,
            (float) AssessmentResult::forAssessment($retake->id)->where('student_id', $this->failed->id)->first()->percentage,
            'nothing was reconciled'
        );
    }
}
