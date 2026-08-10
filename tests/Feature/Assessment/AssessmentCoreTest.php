<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Assessment Engine V2 — core model + lifecycle guarantees.
 *
 * These lock down the invariants the rest of the engine will be built on:
 * tenant isolation, the mark scheme living on the subject (not the assessment),
 * optional Pass/Fail, and a lifecycle that cannot be short-circuited.
 */
class AssessmentCoreTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function makeAssessment(array $attrs = []): Assessment
    {
        return Assessment::create(array_merge([
            'name' => 'First Terminal',
            'type' => AssessmentType::Examination->value,
        ], $attrs));
    }

    // ── Tenancy ──────────────────────────────────────────────────────────────

    public function test_assessment_is_scoped_to_its_tenant(): void
    {
        $this->makeAssessment();
        $this->assertSame(1, Assessment::count());

        $other = $this->createTenant('beta');
        tenancy()->end();
        tenancy()->initialize($other);

        $this->assertSame(0, Assessment::count(), 'another school must not see this assessment');
    }

    public function test_tenant_id_is_applied_automatically(): void
    {
        $this->assertSame($this->tenant->id, $this->makeAssessment()->tenant_id);
    }

    // ── Type ─────────────────────────────────────────────────────────────────

    public function test_type_is_cast_to_enum_and_drives_entry_model(): void
    {
        $exam = $this->makeAssessment();
        $this->assertSame(AssessmentType::Examination, $exam->type);
        $this->assertFalse($exam->usesIndicatorEntry(), 'an examination uses numeric marks entry');

        $eval = $this->makeAssessment(['type' => AssessmentType::Evaluation->value]);
        $this->assertTrue($eval->usesIndicatorEntry(), 'evaluation must not be faked as a marks table');
    }

    // ── Mark scheme lives on the subject, not the assessment ────────────────

    public function test_subjects_in_one_assessment_may_carry_different_mark_schemes(): void
    {
        $a = $this->makeAssessment();

        $maths  = AssessmentSubject::create([
            'assessment_id' => $a->id, 'subject_id' => 1, 'full_marks' => 100, 'pass_marks' => 35,
        ]);
        $health = AssessmentSubject::create([
            'assessment_id' => $a->id, 'subject_id' => 2, 'full_marks' => 50, 'pass_marks' => 18,
        ]);

        $this->assertEquals(100.0, (float) $maths->full_marks);
        $this->assertEquals(50.0, (float) $health->full_marks);
        $this->assertSame(2, $a->subjects()->count());
    }

    public function test_full_marks_are_derived_from_components_when_present(): void
    {
        $a       = $this->makeAssessment();
        $subject = AssessmentSubject::create([
            'assessment_id' => $a->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);

        AssessmentComponent::create([
            'assessment_subject_id' => $subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75, 'pass_marks' => 27,
        ]);
        AssessmentComponent::create([
            'assessment_subject_id' => $subject->id, 'name' => 'Practical',
            'component_type' => 'practical', 'full_marks' => 25, 'pass_marks' => 10,
        ]);

        $this->assertEquals(100.0, $subject->effectiveFullMarks());
        $this->assertTrue($subject->hasComponents());
    }

    public function test_a_subject_without_components_falls_back_to_its_own_full_marks(): void
    {
        $a       = $this->makeAssessment();
        $subject = AssessmentSubject::create([
            'assessment_id' => $a->id, 'subject_id' => 1, 'full_marks' => 50,
        ]);

        $this->assertFalse($subject->hasComponents());
        $this->assertEquals(50.0, $subject->effectiveFullMarks());
    }

    // ── Pass/Fail is optional ────────────────────────────────────────────────

    public function test_pass_marks_may_be_omitted_entirely(): void
    {
        $a       = $this->makeAssessment();
        $subject = AssessmentSubject::create([
            'assessment_id' => $a->id, 'subject_id' => 1, 'full_marks' => 100, 'pass_marks' => null,
        ]);

        $this->assertNull($subject->pass_marks);
        $this->assertFalse($subject->hasPassRule(), 'a school may record marks without any pass concept');
    }

    // ── Optional-subject aggregation flags (OPEN-002) ───────────────────────

    public function test_aggregation_flags_default_to_counting_everything(): void
    {
        $a       = $this->makeAssessment();
        $subject = AssessmentSubject::create([
            'assessment_id' => $a->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);

        $this->assertTrue($subject->counts_toward_total);
        $this->assertTrue($subject->counts_toward_gpa);
        $this->assertTrue($subject->counts_toward_rank);
        $this->assertFalse($subject->is_optional);
    }

    public function test_an_optional_subject_can_be_excluded_from_gpa_and_rank_only(): void
    {
        $a       = $this->makeAssessment();
        $subject = AssessmentSubject::create([
            'assessment_id' => $a->id, 'subject_id' => 3, 'full_marks' => 100,
            'is_optional' => true, 'counts_toward_gpa' => false, 'counts_toward_rank' => false,
        ]);

        $this->assertTrue($subject->counts_toward_total, 'still contributes to the total');
        $this->assertFalse($subject->counts_toward_gpa);
        $this->assertFalse($subject->counts_toward_rank);
    }

    // ── Scope ────────────────────────────────────────────────────────────────

    public function test_one_assessment_can_span_several_classes(): void
    {
        $a = $this->makeAssessment();

        AssessmentScope::create(['assessment_id' => $a->id, 'class_id' => 1]);
        AssessmentScope::create(['assessment_id' => $a->id, 'class_id' => 2, 'section_id' => 5]);

        $this->assertSame(2, $a->scopes()->count());
        $this->assertTrue($a->scopes()->first()->coversWholeClass());
    }

    // ── Lifecycle ────────────────────────────────────────────────────────────

    public function test_a_new_assessment_starts_as_draft_and_is_open_for_entry(): void
    {
        $a = $this->makeAssessment();

        $this->assertSame(AssessmentStatus::Draft, $a->status);
        $this->assertFalse($a->isLockedForEntry());
        $this->assertFalse($a->isPublished());
    }

    public function test_draft_cannot_jump_straight_to_published(): void
    {
        $a = $this->makeAssessment();

        $this->assertTrue($a->canTransitionTo(AssessmentStatus::Calculated));
        $this->assertFalse(
            $a->canTransitionTo(AssessmentStatus::Published),
            'publication must pass through verification and approval'
        );
    }

    public function test_verification_freezes_entry(): void
    {
        $a = $this->makeAssessment(['status' => AssessmentStatus::Verified->value]);

        $this->assertTrue($a->isLockedForEntry());
    }

    public function test_a_published_assessment_cannot_be_reopened(): void
    {
        $a = $this->makeAssessment(['status' => AssessmentStatus::Published->value]);

        $this->assertTrue($a->isPublished());
        $this->assertTrue($a->isLockedForEntry());
        $this->assertFalse($a->canTransitionTo(AssessmentStatus::Draft));
        $this->assertFalse($a->canTransitionTo(AssessmentStatus::Calculated));

        // The only routes out are withholding it or superseding it via correction.
        $this->assertTrue($a->canTransitionTo(AssessmentStatus::Withheld));
        $this->assertTrue($a->canTransitionTo(AssessmentStatus::Superseded));
    }

    public function test_verified_can_be_returned_to_calculated(): void
    {
        $a = $this->makeAssessment(['status' => AssessmentStatus::Verified->value]);

        $this->assertTrue(
            $a->canTransitionTo(AssessmentStatus::Calculated),
            'a reviewer must be able to send results back'
        );
    }

    public function test_only_published_results_are_visible_to_families(): void
    {
        foreach ([AssessmentStatus::Draft, AssessmentStatus::Calculated,
                  AssessmentStatus::Verified, AssessmentStatus::Approved,
                  AssessmentStatus::Withheld] as $status) {
            $this->assertFalse(
                $status->isVisibleToFamilies(),
                $status->value.' must not be visible to students or guardians'
            );
        }

        $this->assertTrue(AssessmentStatus::Published->isVisibleToFamilies());
    }

    public function test_published_scope_returns_only_published_assessments(): void
    {
        $this->makeAssessment(['name' => 'Draft one']);
        $this->makeAssessment(['name' => 'Live one', 'status' => AssessmentStatus::Published->value]);

        $this->assertSame(1, Assessment::published()->count());
        $this->assertSame('Live one', Assessment::published()->first()->name);
    }
}
