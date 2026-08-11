<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentType;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSource;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\CombinedAssessmentService;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Combined assessments: base exam + sources + five combination methods.
 *
 * Every method works on source PERCENTAGES rather than raw marks, so a 50-mark
 * terminal and a 100-mark annual combine sensibly. Sources stay independent,
 * and correcting one cascades into anything that combines it.
 */
class CombinedAssessmentTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private CombinedAssessmentService $svc;
    private User $student;
    private Assessment $first;
    private Assessment $second;
    private Assessment $combined;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->svc     = new CombinedAssessmentService(new GradingService());
        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1,
        ]);

        $scale = GradeScale::create(['name' => 'Scale', 'is_default' => true]);
        foreach ([['A', 4.0, 70, 100], ['B', 3.0, 35, 69.99], ['C', 2.0, 0, 34.99]] as [$n, $gp, $f, $t]) {
            MarksGradeModel::create([
                'grade_scale_id' => $scale->id, 'name' => $n, 'grade_point' => $gp,
                'percent_from' => $f, 'percent_to' => $t, 'remarks' => $n,
            ]);
        }

        $this->first  = Assessment::create(['name' => 'First Terminal', 'status' => 'published']);
        $this->second = Assessment::create(['name' => 'Annual', 'status' => 'published']);

        $this->combined = Assessment::create([
            'name' => 'Final Result',
            'type' => AssessmentType::Combined->value,
            'grading_system_id' => $scale->id,
        ]);
        AssessmentScope::create(['assessment_id' => $this->combined->id, 'class_id' => 7]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function sourceResult(Assessment $a, float $pct, float $obtained = 0, float $full = 100, ?User $for = null): void
    {
        AssessmentResult::create([
            'assessment_id'    => $a->id,
            'student_id'       => ($for ?? $this->student)->id,
            'class_id'         => 7,
            'percentage'       => $pct,
            'total_obtained'   => $obtained ?: $pct,
            'total_full_marks' => $full,
        ]);
    }

    private function link(Assessment $source, ?float $weight = null, bool $isBase = false, int $order = 0): AssessmentSource
    {
        return AssessmentSource::create([
            'assessment_id'        => $this->combined->id,
            'source_assessment_id' => $source->id,
            'weight'               => $weight,
            'is_base'              => $isBase,
            'sort_order'           => $order,
        ]);
    }

    private function method(string $method): Assessment
    {
        $this->combined->update(['combination_method' => $method]);

        return $this->combined->fresh();
    }

    private function combinedResult(): AssessmentResult
    {
        return AssessmentResult::where('assessment_id', $this->combined->id)
            ->where('student_id', $this->student->id)->firstOrFail();
    }

    // ── The five methods ────────────────────────────────────────────────────

    public function test_weighted_folds_base_and_current_by_their_weights(): void
    {
        // The spec's own example: base 30% + current 70%.
        $this->sourceResult($this->first, 50.0);
        $this->sourceResult($this->second, 90.0);
        $this->link($this->first, weight: 30, isBase: true, order: 1);
        $this->link($this->second, weight: 70, order: 2);

        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_WEIGHTED));

        // (50×30 + 90×70) / 100 = 78
        $this->assertEquals(78.0, (float) $this->combinedResult()->percentage);
        $this->assertSame('A', $this->combinedResult()->grade);
    }

    public function test_average_treats_sources_equally(): void
    {
        $this->sourceResult($this->first, 40.0);
        $this->sourceResult($this->second, 80.0);
        $this->link($this->first, order: 1);
        $this->link($this->second, order: 2);

        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_AVERAGE));

        $this->assertEquals(60.0, (float) $this->combinedResult()->percentage);
    }

    public function test_best_of_takes_the_highest_source(): void
    {
        $this->sourceResult($this->first, 45.0);
        $this->sourceResult($this->second, 88.0);
        $this->link($this->first, order: 1);
        $this->link($this->second, order: 2);

        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_BEST_OF));

        $this->assertEquals(88.0, (float) $this->combinedResult()->percentage);
    }

    public function test_aggregate_adds_marks_before_taking_a_percentage(): void
    {
        // A 50-mark paper scored 25 (50%) and a 100-mark scored 90 (90%):
        // aggregate is 115/150 = 76.67%, NOT the 70% a naive average gives.
        $this->sourceResult($this->first, 50.0, obtained: 25, full: 50);
        $this->sourceResult($this->second, 90.0, obtained: 90, full: 100);
        $this->link($this->first, order: 1);
        $this->link($this->second, order: 2);

        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_AGGREGATE));

        $this->assertEquals(76.67, (float) $this->combinedResult()->percentage);
    }

    public function test_current_previous_takes_the_newest_source_with_a_result(): void
    {
        $this->sourceResult($this->first, 40.0);
        $this->sourceResult($this->second, 85.0);
        $this->link($this->first, order: 1);
        $this->link($this->second, order: 2);

        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_CURRENT_PREVIOUS));

        $this->assertEquals(85.0, (float) $this->combinedResult()->percentage, 'the last configured source');
    }

    public function test_current_previous_falls_back_when_the_latest_is_missing(): void
    {
        // The student sat the first terminal but missed the annual.
        $this->sourceResult($this->first, 40.0);
        $this->link($this->first, order: 1);
        $this->link($this->second, order: 2);

        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_CURRENT_PREVIOUS));

        $this->assertEquals(
            40.0, (float) $this->combinedResult()->percentage,
            'a missed latest sitting must not erase the earlier result'
        );
    }

    // ── Partial participation ───────────────────────────────────────────────

    public function test_weighted_scores_a_student_on_what_they_actually_sat(): void
    {
        // Only the 70%-weight component exists for this student.
        $this->sourceResult($this->second, 90.0);
        $this->link($this->first, weight: 30, isBase: true, order: 1);
        $this->link($this->second, weight: 70, order: 2);

        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_WEIGHTED));

        $this->assertEquals(
            90.0, (float) $this->combinedResult()->percentage,
            'dividing by the full 100 weight would read 63% and penalise a missing sitting'
        );
    }

    public function test_a_student_with_no_source_results_gets_no_combined_row(): void
    {
        $absent = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 2,
        ]);
        $this->sourceResult($this->first, 60.0);
        $this->link($this->first, order: 1);

        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_AVERAGE));

        $this->assertNotNull($this->combinedResult());
        $this->assertNull(
            AssessmentResult::where('assessment_id', $this->combined->id)
                ->where('student_id', $absent->id)->first(),
            'no sources means no combined result — not a zero'
        );
    }

    // ── Optionality carries through ─────────────────────────────────────────

    public function test_a_combined_result_has_no_pass_verdict_without_its_own_pass_rule(): void
    {
        $this->sourceResult($this->first, 20.0);
        $this->link($this->first, order: 1);

        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_AVERAGE));

        $this->assertNull(
            $this->combinedResult()->is_pass,
            'the combined assessment carries its own rules, not the sources\''
        );
    }

    // ── Cascade (V2 §15) ────────────────────────────────────────────────────

    public function test_correcting_a_source_recalculates_the_combined_result(): void
    {
        $this->sourceResult($this->first, 40.0);
        $this->link($this->first, order: 1);
        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_AVERAGE));
        $this->assertEquals(40.0, (float) $this->combinedResult()->percentage);

        // The source is re-marked.
        AssessmentResult::where('assessment_id', $this->first->id)
            ->update(['percentage' => 90.0, 'total_obtained' => 90]);

        $touched = $this->svc->recalculateDependents($this->first->fresh());

        $this->assertArrayHasKey($this->combined->id, $touched);
        $this->assertEquals(90.0, (float) $this->combinedResult()->percentage);
    }

    public function test_a_published_combined_result_is_not_silently_rewritten(): void
    {
        $this->sourceResult($this->first, 40.0);
        $this->link($this->first, order: 1);
        $this->svc->calculate($this->method(CombinedAssessmentService::METHOD_AVERAGE));

        $this->combined->update(['status' => 'published']);

        AssessmentResult::where('assessment_id', $this->first->id)->update(['percentage' => 90.0]);
        $touched = $this->svc->recalculateDependents($this->first->fresh());

        $this->assertSame([], $touched, 'a published combined result changes only through a correction');
        $this->assertEquals(40.0, (float) $this->combinedResult()->percentage);
    }

    // ── Type guard ──────────────────────────────────────────────────────────

    public function test_only_combined_assessments_are_folded_from_sources(): void
    {
        $exam = Assessment::create(['name' => 'Terminal', 'type' => AssessmentType::Examination->value]);

        $this->assertFalse($this->svc->handles($exam));
        $this->assertTrue($this->svc->handles($this->combined));
    }
}
