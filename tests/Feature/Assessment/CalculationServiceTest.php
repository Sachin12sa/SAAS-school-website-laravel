<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\Assessment\GpaRule;
use App\Models\Assessment\PassCondition;
use App\Models\Assessment\PassRule;
use App\Models\GradeScale;
use App\Models\MarksGradeModel;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\CalculationService;
use App\Services\Assessment\EntryService;
use App\Services\GradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Entries → results.
 *
 * The behaviours that matter most: optional things stay null rather than 0,
 * grades come from GradingService rather than being recomputed here, and a
 * failed component fails the subject even when the total looks healthy.
 */
class CalculationServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private EntryService $entries;
    private CalculationService $calc;
    private Assessment $assessment;
    private AssessmentSubject $subject;
    private AssessmentComponent $theory;
    private AssessmentComponent $practical;
    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->entries = new EntryService();
        $this->calc    = new CalculationService(new GradingService(), app(\App\Services\Assessment\EvaluationResultBridge::class), app(\App\Services\Assessment\CombinedAssessmentService::class));
        $this->teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);

        // A grading scale so bands are the school's, not the NEB fallback.
        $scale = GradeScale::create(['name' => 'School Scale', 'is_default' => true]);
        foreach ([
            ['A+', 4.0, 90, 100], ['A', 3.6, 80, 89.99], ['B+', 3.2, 70, 79.99],
            ['B', 2.8, 60, 69.99], ['C+', 2.4, 50, 59.99], ['C', 2.0, 40, 49.99],
            ['D', 1.6, 35, 39.99],
        ] as [$name, $gp, $from, $to]) {
            MarksGradeModel::create([
                'grade_scale_id' => $scale->id, 'name' => $name, 'grade_point' => $gp,
                'percent_from' => $from, 'percent_to' => $to,
            ]);
        }

        $this->assessment = Assessment::create([
            'name' => 'First Terminal', 'grading_system_id' => $scale->id,
        ]);
        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 1,
            'full_marks' => 100, 'credit_hours' => 4,
        ]);
        $this->theory = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75, 'pass_marks' => 27,
        ]);
        $this->practical = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Practical',
            'component_type' => 'practical', 'full_marks' => 25, 'pass_marks' => 10,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function enter(int $studentId, ?float $theory, ?float $practical): void
    {
        $this->entries->record($this->theory, $studentId, $theory, EntryStatus::Entered, $this->teacher);
        $this->entries->record($this->practical, $studentId, $practical, EntryStatus::Entered, $this->teacher);
    }

    private function resultFor(int $studentId): AssessmentResult
    {
        return AssessmentResult::where('student_id', $studentId)->firstOrFail();
    }

    private function subjectResultFor(int $studentId): AssessmentSubjectResult
    {
        return AssessmentSubjectResult::where('student_id', $studentId)->firstOrFail();
    }

    // ── Core arithmetic + grading ───────────────────────────────────────────

    public function test_marks_roll_up_into_a_subject_and_overall_result(): void
    {
        $this->enter(501, 60.0, 20.0);        // 80 / 100

        $summary = $this->calc->calculate($this->assessment);

        $this->assertSame(1, $summary['students']);

        $subject = $this->subjectResultFor(501);
        $this->assertEquals(80.0, (float) $subject->obtained);
        $this->assertEquals(100.0, (float) $subject->full_marks);
        $this->assertEquals(80.0, (float) $subject->percentage);
        $this->assertSame('A', $subject->grade, 'the grade comes from the configured bands');
        $this->assertEquals(3.6, (float) $subject->grade_point);

        $overall = $this->resultFor(501);
        $this->assertEquals(80.0, (float) $overall->total_obtained);
        $this->assertEquals(80.0, (float) $overall->percentage);
        $this->assertSame('A', $overall->grade);
    }

    public function test_a_zero_is_graded_rather_than_treated_as_missing(): void
    {
        $this->enter(502, 0.0, 0.0);

        $this->calc->calculate($this->assessment);

        $subject = $this->subjectResultFor(502);
        $this->assertEquals(0.0, (float) $subject->obtained);
        $this->assertEquals(0.0, (float) $subject->percentage);
        $this->assertSame('entered', $subject->status);
    }

    // ── Absent, exempt and incomplete produce null, not zero ────────────────

    public function test_an_absent_subject_has_no_marks_and_no_percentage(): void
    {
        $this->entries->markAbsent($this->theory, 503, $this->teacher);
        $this->entries->markAbsent($this->practical, 503, $this->teacher);

        $this->calc->calculate($this->assessment);

        $subject = $this->subjectResultFor(503);
        $this->assertSame('absent', $subject->status);
        $this->assertNull($subject->obtained, 'absent must not become a zero score');
        $this->assertNull($subject->percentage);
        $this->assertNull($subject->grade);

        $this->assertSame(1, $this->resultFor(503)->subjects_absent);
    }

    public function test_a_partly_entered_subject_is_incomplete_not_absent(): void
    {
        $this->entries->record($this->theory, 504, 50.0, EntryStatus::Entered, $this->teacher);
        $this->entries->record($this->practical, 504, null, EntryStatus::NotEntered, $this->teacher);

        $this->calc->calculate($this->assessment);

        $subject = $this->subjectResultFor(504);
        $this->assertSame('incomplete', $subject->status);
        $this->assertNull($subject->obtained, 'a half-entered subject has no meaningful total yet');

        $overall = $this->resultFor(504);
        $this->assertSame(1, $overall->subjects_incomplete);
        $this->assertTrue($overall->isIncomplete());
    }

    // ── Pass is optional ────────────────────────────────────────────────────

    public function test_without_a_pass_rule_the_result_has_no_pass_concept(): void
    {
        $this->enter(505, 10.0, 2.0);      // a low score

        $this->calc->calculate($this->assessment);

        $this->assertNull($this->subjectResultFor(505)->is_pass);
        $this->assertNull($this->resultFor(505)->is_pass, 'no pass rule means no pass/fail, not "failed"');
        $this->assertTrue($this->resultFor(505)->hasNoPassConcept());
    }

    public function test_a_failed_component_fails_the_subject_despite_a_high_total(): void
    {
        $rule = PassRule::create(['name' => 'Theory + Practical']);
        PassCondition::create([
            'pass_rule_id' => $rule->id, 'target' => 'component',
            'component_type' => 'theory', 'value' => 27,
        ]);
        PassCondition::create([
            'pass_rule_id' => $rule->id, 'target' => 'component',
            'component_type' => 'practical', 'value' => 10,
        ]);
        $this->assessment->update(['pass_rule_id' => $rule->id]);

        // 70 theory (well clear) but only 5 practical (below 10) → 75/100 = 75%.
        $this->enter(506, 70.0, 5.0);

        $this->calc->calculate($this->assessment->fresh());

        $subject = $this->subjectResultFor(506);
        $this->assertEquals(75.0, (float) $subject->percentage);
        $this->assertFalse($subject->is_pass, 'a strong theory score must not rescue a failed practical');

        $overall = $this->resultFor(506);
        $this->assertFalse($overall->is_pass);
        $this->assertSame(1, $overall->subjects_failed);
    }

    public function test_a_passing_student_is_marked_pass(): void
    {
        $rule = PassRule::create(['name' => 'Total only']);
        PassCondition::create(['pass_rule_id' => $rule->id, 'target' => 'total', 'value' => 35]);
        $this->assessment->update(['pass_rule_id' => $rule->id]);

        $this->enter(507, 50.0, 20.0);     // 70

        $this->calc->calculate($this->assessment->fresh());

        $this->assertTrue($this->subjectResultFor(507)->is_pass);
        $this->assertTrue($this->resultFor(507)->is_pass);
    }

    public function test_an_absent_student_cannot_pass_when_a_pass_rule_exists(): void
    {
        $rule = PassRule::create(['name' => 'Total only']);
        PassCondition::create(['pass_rule_id' => $rule->id, 'target' => 'total', 'value' => 35]);
        $this->assessment->update(['pass_rule_id' => $rule->id]);

        $this->entries->markAbsent($this->theory, 508, $this->teacher);
        $this->entries->markAbsent($this->practical, 508, $this->teacher);

        $this->calc->calculate($this->assessment->fresh());

        $this->assertFalse($this->subjectResultFor(508)->is_pass);
    }

    // ── GPA is optional ─────────────────────────────────────────────────────

    public function test_gpa_is_null_when_no_gpa_rule_is_configured(): void
    {
        $this->enter(509, 60.0, 20.0);

        $this->calc->calculate($this->assessment);

        $this->assertNull($this->resultFor(509)->gpa, 'GPA off must be null, not 0.00');
    }

    public function test_gpa_is_computed_when_enabled(): void
    {
        $gpaRule = GpaRule::create(['name' => 'Simple', 'methodology' => 'simple']);
        $this->assessment->update(['gpa_rule_id' => $gpaRule->id]);

        $this->enter(510, 60.0, 20.0);     // 80% → A → 3.6

        $this->calc->calculate($this->assessment->fresh());

        $this->assertEquals(3.6, (float) $this->resultFor(510)->gpa);
    }

    public function test_a_disabled_gpa_rule_produces_no_gpa(): void
    {
        $gpaRule = GpaRule::create(['name' => 'Off', 'is_enabled' => false]);
        $this->assessment->update(['gpa_rule_id' => $gpaRule->id]);

        $this->enter(511, 60.0, 20.0);
        $this->calc->calculate($this->assessment->fresh());

        $this->assertNull($this->resultFor(511)->gpa);
    }

    // ── Optional subjects ───────────────────────────────────────────────────

    public function test_a_subject_excluded_from_the_total_is_not_counted(): void
    {
        $extra = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 2,
            'full_marks' => 50, 'counts_toward_total' => false,
        ]);

        $this->enter(512, 60.0, 20.0);                       // 80 of 100, counted
        $this->entries->record($extra, 512, 40.0, EntryStatus::Entered, $this->teacher);

        $this->calc->calculate($this->assessment);

        $overall = $this->resultFor(512);
        $this->assertEquals(80.0, (float) $overall->total_obtained, 'the excluded subject adds nothing');
        $this->assertEquals(100.0, (float) $overall->total_full_marks);
        $this->assertSame(1, $overall->subjects_counted);
    }

    // ── Re-running ──────────────────────────────────────────────────────────

    public function test_recalculating_updates_rather_than_duplicating(): void
    {
        $this->enter(513, 60.0, 20.0);
        $this->calc->calculate($this->assessment);

        // A correction, then recalculate.
        $this->entries->record($this->theory, 513, 70.0, EntryStatus::Entered, $this->teacher);
        $this->calc->calculate($this->assessment);

        $this->assertSame(1, AssessmentResult::where('student_id', 513)->count());
        $this->assertEquals(90.0, (float) $this->resultFor(513)->total_obtained);
        $this->assertSame('A+', $this->resultFor(513)->grade);
    }

    // ── Tenancy ─────────────────────────────────────────────────────────────

    public function test_results_are_scoped_to_their_tenant(): void
    {
        $this->enter(514, 60.0, 20.0);
        $this->calc->calculate($this->assessment);
        $this->assertSame(1, AssessmentResult::count());

        $other = $this->createTenant('beta');
        tenancy()->end();
        tenancy()->initialize($other);

        $this->assertSame(0, AssessmentResult::count());
        $this->assertSame(0, AssessmentSubjectResult::count());
    }
}
