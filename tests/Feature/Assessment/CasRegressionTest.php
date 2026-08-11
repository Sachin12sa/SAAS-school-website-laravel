<?php

namespace Tests\Feature\Assessment;

use App\Models\Cas\CasAssessment;
use App\Models\Cas\CurriculumUnit;
use App\Models\Cas\LearningOutcome;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Cas\CasResultService;
use App\Services\Cas\CasSettings;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * CAS characterization suite — written BEFORE folding CAS into the V2 pipeline.
 *
 * The CAS module had zero test coverage, and it implements a government
 * guideline (CDC 2083) whose arithmetic must not drift. These tests pin the
 * behaviour that exists today so the unification cannot silently change what a
 * child's progress report says:
 *
 *   - the guideline formula: sum(effective) / (maxLevel × assessed) × 100
 *   - "effective rating" = support rating supersedes the regular one
 *   - unassessed indicators are EXCLUDED from the divisor, never counted as 0
 *   - maxLevel follows CasSettings, so a 5-level school scales correctly
 *
 * If a later increment breaks one of these, it broke a school's compliance
 * report — not merely a feature.
 */
class CasRegressionTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private CasResultService $svc;
    private User $student;
    private CurriculumUnit $unit;
    private int $sessionId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->svc     = new CasResultService(new GradingService());
        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 4, 'roll_number' => 1,
        ]);

        // A CAS grade scale so gradeFor() is deterministic rather than relying
        // on the NEB fallback.
        $scale = GradeScale::create(['name' => 'CAS Scale', 'is_default' => true]);
        foreach ([
            ['A', 4.0, 75, 100], ['B', 3.0, 50, 74.99], ['C', 2.0, 35, 49.99],
        ] as [$name, $gp, $from, $to]) {
            MarksGradeModel::create([
                'grade_scale_id' => $scale->id, 'name' => $name, 'grade_point' => $gp,
                'percent_from' => $from, 'percent_to' => $to, 'remarks' => $name.' remark',
            ]);
        }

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

    private function outcome(string $text = 'Indicator'): LearningOutcome
    {
        return LearningOutcome::create([
            'curriculum_unit_id' => $this->unit->id,
            'description'        => $text,
            'is_active'          => true,
        ]);
    }

    private function rate(LearningOutcome $outcome, ?int $regular, ?int $support = null): CasAssessment
    {
        return CasAssessment::create([
            'academic_session_id' => $this->sessionId,
            'student_id'          => $this->student->id,
            'learning_outcome_id' => $outcome->id,
            'regular_rating'      => $regular,
            'support_rating'      => $support,
        ]);
    }

    // ── The guideline formula ───────────────────────────────────────────────

    public function test_unit_percent_follows_the_cdc_formula(): void
    {
        // Four indicators rated 4, 3, 2, 3 = 12 of a possible 16 → 75%.
        foreach ([4, 3, 2, 3] as $rating) {
            $this->rate($this->outcome(), $rating);
        }

        $result = $this->svc->unitResult($this->student->id, $this->unit->fresh(), $this->sessionId);

        $this->assertSame(4, $result['assessed']);
        $this->assertSame(12, $result['sum']);
        $this->assertEquals(75.0, $result['percent'], 'sum / (maxLevel 4 × 4 assessed) × 100');
        $this->assertSame('A', $result['level']);
    }

    public function test_all_top_ratings_give_one_hundred_percent(): void
    {
        foreach (range(1, 3) as $i) {
            $this->rate($this->outcome(), 4);
        }

        $this->assertEquals(
            100.0,
            $this->svc->unitResult($this->student->id, $this->unit->fresh(), $this->sessionId)['percent']
        );
    }

    // ── Unassessed indicators are excluded, never zero ──────────────────────

    public function test_unassessed_indicators_are_excluded_from_the_divisor(): void
    {
        $rated = $this->outcome('Rated');
        $this->outcome('Never rated');       // no CasAssessment row at all
        $this->rate($rated, 4);

        $result = $this->svc->unitResult($this->student->id, $this->unit->fresh(), $this->sessionId);

        $this->assertSame(2, $result['total'], 'both indicators exist');
        $this->assertSame(1, $result['assessed'], 'only one has been rated');
        $this->assertEquals(
            100.0, $result['percent'],
            'an unrated indicator must not be counted as a zero — that would read 50%'
        );
    }

    public function test_a_unit_with_no_ratings_has_a_null_percent_not_zero(): void
    {
        $this->outcome();

        $result = $this->svc->unitResult($this->student->id, $this->unit->fresh(), $this->sessionId);

        $this->assertNull($result['percent'], 'nothing assessed yet is not "scored 0%"');
        $this->assertNull($result['level']);
    }

    // ── Support rating supersedes ───────────────────────────────────────────

    public function test_the_support_rating_supersedes_the_regular_one(): void
    {
        // A child rated 1 (Below Basic), re-taught, then re-assessed at 4.
        $outcome = $this->outcome();
        $this->rate($outcome, regular: 1, support: 4);

        $result = $this->svc->unitResult($this->student->id, $this->unit->fresh(), $this->sessionId);

        $this->assertSame(4, $result['sum'], 'the remedial re-assessment is what counts');
        $this->assertEquals(100.0, $result['percent']);
    }

    public function test_a_null_support_rating_leaves_the_regular_one_in_force(): void
    {
        $outcome = $this->outcome();
        $this->rate($outcome, regular: 2, support: null);

        $this->assertSame(
            2,
            $this->svc->unitResult($this->student->id, $this->unit->fresh(), $this->sessionId)['sum']
        );
    }

    public function test_a_support_rating_of_zero_is_not_treated_as_absent(): void
    {
        // Guards the ?? operator: support_rating 0 must not fall through to
        // regular_rating. (0 is outside the CDC 1-4 range but the model must
        // not silently reinterpret a stored value.)
        $outcome = $this->outcome();
        $this->rate($outcome, regular: 3, support: 0);

        $this->assertSame(0, $this->rateEffective($outcome));
    }

    private function rateEffective(LearningOutcome $outcome): ?int
    {
        return CasAssessment::where('learning_outcome_id', $outcome->id)->first()->effective_rating;
    }

    // ── maxLevel is configurable ────────────────────────────────────────────

    public function test_the_divisor_follows_the_schools_configured_level_count(): void
    {
        // A five-level school: 4 of 5 is 80%, not the 100% a hardcoded 4 would give.
        CasSettings::save(
            classIds: [4],
            levels: [
                ['value' => 1, 'en' => 'One'], ['value' => 2, 'en' => 'Two'],
                ['value' => 3, 'en' => 'Three'], ['value' => 4, 'en' => 'Four'],
                ['value' => 5, 'en' => 'Five'],
            ],
            gradeScaleId: null,
            supportThreshold: 2,
        );

        $this->assertSame(5, CasSettings::maxLevel());

        $this->rate($this->outcome(), 4);

        $this->assertEquals(
            80.0,
            $this->svc->unitResult($this->student->id, $this->unit->fresh(), $this->sessionId)['percent'],
            'maxLevel must come from settings, never a hardcoded 4'
        );
    }

    // ── Subject level ───────────────────────────────────────────────────────

    public function test_subject_percent_spans_every_unit(): void
    {
        // Unit 1: two indicators at 4 → 8/8. Unit 2: two at 2 → 4/8.
        // Together 12 of 16 → 75%.
        foreach ([4, 4] as $r) {
            $this->rate($this->outcome(), $r);
        }

        $unit2 = CurriculumUnit::create([
            'class_id' => 4, 'subject_id' => 1, 'title' => 'Unit 2',
            'source' => 'cdc', 'is_active' => true,
        ]);
        foreach ([2, 2] as $r) {
            CasAssessment::create([
                'academic_session_id' => $this->sessionId,
                'student_id'          => $this->student->id,
                'learning_outcome_id' => LearningOutcome::create([
                    'curriculum_unit_id' => $unit2->id, 'description' => 'I', 'is_active' => true,
                ])->id,
                'regular_rating'      => $r,
            ]);
        }

        $result = $this->svc->subjectResult($this->student->id, 4, 1, $this->sessionId);

        $this->assertSame(2, $result['units']->count());
        $this->assertSame(4, $result['assessed']);
        $this->assertSame(12, $result['sum']);
        $this->assertEquals(75.0, $result['percent']);
        $this->assertSame('A', $result['grade']['letter']);
    }

    public function test_an_inactive_unit_is_excluded(): void
    {
        $this->rate($this->outcome(), 4);

        CurriculumUnit::create([
            'class_id' => 4, 'subject_id' => 1, 'title' => 'Retired unit',
            'source' => 'school', 'is_active' => false,
        ]);

        $this->assertSame(
            1,
            $this->svc->subjectResult($this->student->id, 4, 1, $this->sessionId)['units']->count()
        );
    }

    public function test_an_inactive_outcome_is_excluded_from_the_total(): void
    {
        $this->rate($this->outcome(), 4);
        LearningOutcome::create([
            'curriculum_unit_id' => $this->unit->id,
            'description'        => 'Retired indicator',
            'is_active'          => false,
        ]);

        $result = $this->svc->unitResult($this->student->id, $this->unit->fresh(), $this->sessionId);

        $this->assertSame(1, $result['total'], 'a retired indicator is not part of the denominator');
    }

    // ── Grading ─────────────────────────────────────────────────────────────

    public function test_percent_maps_to_the_configured_cas_grade_scale(): void
    {
        $this->assertSame('A', $this->svc->gradeFor(80.0)['letter']);
        $this->assertSame('B', $this->svc->gradeFor(60.0)['letter']);
        $this->assertSame('C', $this->svc->gradeFor(40.0)['letter']);
        $this->assertEquals(4.0, $this->svc->gradeFor(80.0)['gpa']);
    }

    // ── Batch bridge (exam prefill reads this) ──────────────────────────────

    public function test_subject_percents_batches_the_same_arithmetic(): void
    {
        foreach ([4, 2] as $r) {
            $this->rate($this->outcome(), $r);
        }

        $percents = $this->svc->subjectPercents(
            4, 1, $this->sessionId, collect([$this->student->id])
        );

        $this->assertEquals(
            75.0, $percents[$this->student->id],
            'the batch path must agree with subjectResult() exactly'
        );
    }

    public function test_a_student_with_no_ratings_is_absent_from_the_batch(): void
    {
        $this->outcome();

        $percents = $this->svc->subjectPercents(
            4, 1, $this->sessionId, collect([$this->student->id])
        );

        $this->assertArrayNotHasKey(
            $this->student->id, $percents,
            'no ratings means no percent — not a zero that would prefill an exam with 0'
        );
    }

    // ── Tenancy ─────────────────────────────────────────────────────────────

    public function test_cas_data_is_tenant_scoped(): void
    {
        $this->rate($this->outcome(), 4);
        $this->assertSame(1, CasAssessment::count());

        $other = $this->createTenant('beta');
        tenancy()->end();
        tenancy()->initialize($other);

        $this->assertSame(0, CasAssessment::count());
        $this->assertSame(0, CurriculumUnit::count());
    }
}
