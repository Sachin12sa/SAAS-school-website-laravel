<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentAudit;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\RankingRule;
use App\Models\Assessment\ResultVersion;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\AuditService;
use App\Services\Assessment\CalculationService;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\GovernanceException;
use App\Services\Assessment\RankingService;
use App\Services\Assessment\ResultGovernanceService;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The result lifecycle end to end.
 *
 * What is proved here: results cannot reach families before they are approved,
 * publication freezes exactly what was shown, a correction supersedes rather
 * than overwrites, and nothing happens without an audit entry.
 */
class ResultGovernanceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private ResultGovernanceService $gov;
    private EntryService $entries;
    private Assessment $assessment;
    private AssessmentComponent $theory;
    private User $admin;
    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->entries = new EntryService();
        $this->gov     = new ResultGovernanceService(
            new CalculationService(new GradingService(), app(\App\Services\Assessment\EvaluationResultBridge::class), app(\App\Services\Assessment\CombinedAssessmentService::class)),
            new RankingService(),
            new AuditService(),
        );

        $this->admin   = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams', 'result'],
        ]);

        $scale = GradeScale::create(['name' => 'Scale', 'is_default' => true]);
        MarksGradeModel::create([
            'grade_scale_id' => $scale->id, 'name' => 'A', 'grade_point' => 3.6,
            'percent_from' => 35, 'percent_to' => 100,
        ]);

        $this->assessment = Assessment::create([
            'name' => 'First Terminal', 'grading_system_id' => $scale->id,
        ]);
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

    private function enter(int $studentId, float $mark): void
    {
        $this->entries->record($this->theory, $studentId, $mark, EntryStatus::Entered, $this->teacher);
    }

    private function seedAndPublish(): void
    {
        $this->enter(1, 80.0);
        $this->enter(2, 60.0);

        $this->gov->calculate($this->assessment, $this->admin);
        $this->gov->verify($this->assessment->fresh(), $this->admin);
        $this->gov->approve($this->assessment->fresh(), $this->admin);
        $this->gov->publish($this->assessment->fresh(), $this->admin);
    }

    // ── The forward path ────────────────────────────────────────────────────

    public function test_the_full_path_moves_draft_to_published(): void
    {
        $this->enter(1, 80.0);

        $summary = $this->gov->calculate($this->assessment, $this->admin);
        $this->assertSame(1, $summary['students']);
        $this->assertSame(AssessmentStatus::Calculated, $this->assessment->fresh()->status);

        $this->gov->verify($this->assessment->fresh(), $this->admin);
        $this->assertSame(AssessmentStatus::Verified, $this->assessment->fresh()->status);

        $this->gov->approve($this->assessment->fresh(), $this->admin);
        $this->assertSame(AssessmentStatus::Approved, $this->assessment->fresh()->status);

        $this->gov->publish($this->assessment->fresh(), $this->admin);
        $this->assertSame(AssessmentStatus::Published, $this->assessment->fresh()->status);
        $this->assertNotNull($this->assessment->fresh()->published_at);
    }

    public function test_results_cannot_be_published_without_approval(): void
    {
        $this->enter(1, 80.0);
        $this->gov->calculate($this->assessment, $this->admin);

        $this->expectException(GovernanceException::class);
        $this->expectExceptionMessage('cannot move to');

        $this->gov->publish($this->assessment->fresh(), $this->admin);
    }

    public function test_a_teacher_cannot_publish_even_after_approval(): void
    {
        $this->enter(1, 80.0);
        $this->gov->calculate($this->assessment, $this->admin);
        $this->gov->verify($this->assessment->fresh(), $this->admin);
        $this->gov->approve($this->assessment->fresh(), $this->admin);

        $this->expectException(GovernanceException::class);
        $this->expectExceptionMessage('not authorised');

        $this->gov->publish($this->assessment->fresh(), $this->teacher);
    }

    // ── Return ──────────────────────────────────────────────────────────────

    public function test_verified_results_can_be_returned_with_a_reason(): void
    {
        $this->enter(1, 80.0);
        $this->gov->calculate($this->assessment, $this->admin);
        $this->gov->verify($this->assessment->fresh(), $this->admin);

        $this->gov->returnForCorrection($this->assessment->fresh(), 'Maths marks look wrong', $this->admin);

        $fresh = $this->assessment->fresh();
        $this->assertSame(AssessmentStatus::Calculated, $fresh->status);
        $this->assertNull($fresh->verified_at, 'the verification is withdrawn too');

        $audit = AssessmentAudit::where('action', 'return')->firstOrFail();
        $this->assertSame('Maths marks look wrong', $audit->reason);
    }

    public function test_returning_without_a_reason_is_refused(): void
    {
        $this->enter(1, 80.0);
        $this->gov->calculate($this->assessment, $this->admin);
        $this->gov->verify($this->assessment->fresh(), $this->admin);

        $this->expectException(GovernanceException::class);
        $this->expectExceptionMessage('reason is required');

        $this->gov->returnForCorrection($this->assessment->fresh(), '   ', $this->admin);
    }

    // ── Publication freezes a version ───────────────────────────────────────

    public function test_publishing_freezes_a_version_of_what_was_shown(): void
    {
        $this->seedAndPublish();

        $version = ResultVersion::where('assessment_id', $this->assessment->id)->firstOrFail();

        $this->assertSame(1, $version->version);
        $this->assertSame(ResultVersion::STATUS_CURRENT, $version->status);
        $this->assertSame(2, $version->student_count);
        $this->assertEqualsWithDelta(80.0, (float) $version->resultFor(1)['percentage'], 0.01);
    }

    public function test_the_version_records_which_configuration_produced_it(): void
    {
        $this->seedAndPublish();

        $snapshot = ResultVersion::where('assessment_id', $this->assessment->id)
            ->firstOrFail()->rule_snapshot;

        $this->assertSame($this->assessment->grading_system_id, $snapshot['grading_system_id']);
        $this->assertSame(1, $snapshot['grading_system_version'], 'the scale VERSION is what makes a reprint safe');
    }

    public function test_publishing_locks_the_grading_system(): void
    {
        $this->seedAndPublish();

        $scale = GradeScale::find($this->assessment->grading_system_id);
        $this->assertTrue($scale->isLocked(), 'a scale that has graded somebody becomes academic history');

        $this->expectException(\RuntimeException::class);
        $scale->update(['methodology' => 'cgpa']);
    }

    // ── Correction ──────────────────────────────────────────────────────────

    public function test_preview_impact_shows_what_a_correction_would_change(): void
    {
        $this->seedAndPublish();

        // A mark is corrected upward but not yet recalculated/committed.
        $this->assessment->fresh()->forceFill(['status' => AssessmentStatus::Draft->value])->save();
        $this->enter(2, 95.0);
        (new CalculationService(new GradingService(), app(\App\Services\Assessment\EvaluationResultBridge::class), app(\App\Services\Assessment\CombinedAssessmentService::class)))->calculate($this->assessment->fresh());

        $changes = $this->gov->previewImpact($this->assessment->fresh());

        $this->assertArrayHasKey(2, $changes);
        $this->assertEqualsWithDelta(60.0, (float) $changes[2]['percentage']['from'], 0.01);
        $this->assertEqualsWithDelta(95.0, (float) $changes[2]['percentage']['to'], 0.01);
        $this->assertArrayNotHasKey(1, $changes, 'the untouched student shows no change');
    }

    public function test_a_correction_supersedes_rather_than_overwrites(): void
    {
        $this->seedAndPublish();

        $this->enter(2, 95.0);
        $out = $this->gov->correct($this->assessment->fresh(), 'Re-totalled on request', $this->admin);

        $this->assertSame(2, $out['version']);

        $versions = ResultVersion::where('assessment_id', $this->assessment->id)
            ->orderBy('version')->get();

        $this->assertSame(ResultVersion::STATUS_SUPERSEDED, $versions[0]->status);
        $this->assertSame($versions[1]->id, $versions[0]->superseded_by);
        $this->assertSame(ResultVersion::STATUS_CURRENT, $versions[1]->status);

        // What the family was originally told is still on the record.
        $this->assertEqualsWithDelta(60.0, (float) $versions[0]->resultFor(2)['percentage'], 0.01);
        $this->assertEqualsWithDelta(95.0, (float) $versions[1]->resultFor(2)['percentage'], 0.01);
    }

    public function test_a_correction_requires_a_reason(): void
    {
        $this->seedAndPublish();

        $this->expectException(GovernanceException::class);
        $this->expectExceptionMessage('requires a reason');

        $this->gov->correct($this->assessment->fresh(), '', $this->admin);
    }

    public function test_a_teacher_cannot_correct_published_results(): void
    {
        $this->seedAndPublish();

        $this->expectException(GovernanceException::class);
        $this->expectExceptionMessage('not authorised');

        $this->gov->correct($this->assessment->fresh(), 'Fixing a mark', $this->teacher);
    }

    public function test_a_correction_recalculates_dependent_ranks(): void
    {
        $rule = RankingRule::create(['name' => 'Class']);
        $this->assessment->update(['ranking_rule_id' => $rule->id]);
        $this->seedAndPublish();

        // Student 2 was second on 60; correct them above student 1.
        $this->enter(2, 99.0);
        $this->gov->correct($this->assessment->fresh(), 'Re-marked', $this->admin);

        $ranks = AssessmentResult::forAssessment($this->assessment->id)
            ->get()->mapWithKeys(fn ($r) => [(int) $r->student_id => $r->rank])->all();

        $this->assertSame(1, $ranks[2], 'the correction cascades into the ranking');
        $this->assertSame(2, $ranks[1]);
    }

    // ── Audit ───────────────────────────────────────────────────────────────

    public function test_every_governance_action_is_audited(): void
    {
        $this->seedAndPublish();

        $actions = AssessmentAudit::pluck('action')->all();

        foreach (['calculate', 'verify', 'approve', 'publish'] as $expected) {
            $this->assertContains($expected, $actions, $expected.' must leave an audit entry');
        }

        $publish = AssessmentAudit::where('action', 'publish')->firstOrFail();
        $this->assertSame($this->admin->id, $publish->actor_id);
        $this->assertSame(AssessmentStatus::Approved->value, $publish->before['status']);
        $this->assertSame(AssessmentStatus::Published->value, $publish->after['status']);
    }

    public function test_audit_records_cannot_be_altered_or_removed(): void
    {
        $this->seedAndPublish();
        $audit = AssessmentAudit::first();

        try {
            $audit->update(['reason' => 'rewritten']);
            $this->fail('an audit record must not be editable');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('cannot be modified', $e->getMessage());
        }

        try {
            $audit->delete();
            $this->fail('an audit record must not be deletable');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('cannot be deleted', $e->getMessage());
        }
    }

    // ── Tenancy ─────────────────────────────────────────────────────────────

    public function test_versions_and_audits_are_tenant_scoped(): void
    {
        $this->seedAndPublish();
        $this->assertSame(1, ResultVersion::count());

        $other = $this->createTenant('beta');
        tenancy()->end();
        tenancy()->initialize($other);

        $this->assertSame(0, ResultVersion::count());
        $this->assertSame(0, AssessmentAudit::count());
    }
}
