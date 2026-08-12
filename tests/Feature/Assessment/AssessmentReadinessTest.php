<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSource;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\ReadinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Type-aware setup: what an assessment needs, whether it says so, and whether
 * Calculate refuses when it is not ready.
 *
 * The defect this closes: an assessment with no classes and no subjects
 * calculated happily, landed in status "Calculated" with zero results, and
 * could then be verified, approved and PUBLISHED — a school would have released
 * an empty exam to families. The screen also never asked a Combined assessment
 * what to combine.
 */
class AssessmentReadinessTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private int $classId;
    private int $subjectId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $now = now();

        $this->classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '7', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // A subject that already describes its own mark scheme — the point of
        // the inheritance being tested below.
        $this->subjectId = DB::table('subjects')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Maths', 'code' => 'MATH',
            'theory_full_marks' => 75, 'theory_pass_marks' => 26,
            'practical_full_marks' => 25, 'practical_pass_marks' => 10,
            'theory_credit_hour' => 3, 'practical_credit_hour' => 1,
            'calculate_marks' => 1,
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function make(AssessmentType $type = AssessmentType::Examination): Assessment
    {
        return Assessment::create([
            'name'   => 'First Terminal',
            'type'   => $type->value,
            'status' => AssessmentStatus::Draft->value,
        ]);
    }

    private function url(Assessment $a, string $path = ''): string
    {
        return $this->tenantUrl($this->tenant, 'admin/assessment/'.$a->id.$path);
    }

    // ── Readiness ────────────────────────────────────────────────────────────

    public function test_an_assessment_with_no_classes_is_not_ready(): void
    {
        $check = app(ReadinessService::class)->check($this->make());

        $this->assertFalse($check['ready']);
        $this->assertSame('No classes selected', $check['blockers'][0]['label']);
    }

    public function test_an_assessment_with_classes_but_no_subjects_is_not_ready(): void
    {
        $assessment = $this->make();
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $this->classId]);
        $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => $this->classId]);

        $check = app(ReadinessService::class)->check($assessment->fresh());

        $this->assertFalse($check['ready']);
        $this->assertContains('No subjects added', array_column($check['blockers'], 'label'));
    }

    public function test_a_combined_assessment_says_it_has_nothing_to_combine(): void
    {
        // This is the case the user hit: pick "Combined", and the screen never
        // asked what to combine.
        $assessment = $this->make(AssessmentType::Combined);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $this->classId]);
        $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => $this->classId]);

        $check = app(ReadinessService::class)->check($assessment->fresh());

        $this->assertFalse($check['ready']);
        $this->assertContains('Nothing to combine yet', array_column($check['blockers'], 'label'));
        // And it points at the screen that fixes it.
        $this->assertSame('admin.assessment.sources', $check['blockers'][0]['route']);
    }

    public function test_a_combined_assessment_with_sources_clears_that_blocker(): void
    {
        $source = $this->make();
        $assessment = $this->make(AssessmentType::Combined);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $this->classId]);
        $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => $this->classId]);

        AssessmentSource::create([
            'assessment_id'        => $assessment->id,
            'source_assessment_id' => $source->id,
            'weight'               => 100,
        ]);

        $labels = array_column(app(ReadinessService::class)->check($assessment->fresh())['blockers'], 'label');

        $this->assertNotContains('Nothing to combine yet', $labels);
    }

    public function test_a_semester_assessment_asks_for_credit_hours(): void
    {
        $assessment = $this->make(AssessmentType::Semester);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $this->classId]);
        $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => $this->classId]);
        AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => $this->subjectId,
            'full_marks' => 100, 'credit_hours' => null,
        ]);

        $labels = array_column(app(ReadinessService::class)->check($assessment->fresh())['blockers'], 'label');

        $this->assertContains('1 subject(s) missing credit hours', $labels);
    }

    // ── The guard ────────────────────────────────────────────────────────────

    public function test_calculating_an_empty_assessment_is_refused(): void
    {
        $assessment = $this->make();

        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/calculate'))
            ->assertRedirect()
            ->assertSessionHas('error');

        // The critical part: it must NOT have moved to Calculated. Before this
        // guard it did, and could then be verified, approved and published.
        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id, 'status' => 'draft',
        ]);
    }

    public function test_the_refusal_names_the_actual_cause(): void
    {
        // "No classes" is guidance, not a refusal — marks entered directly
        // still calculate. The hard reason for an empty assessment is that it
        // has no subjects.
        $this->actingAs($this->admin)
            ->post($this->url($this->make(), '/calculate'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'No subjects added'));
    }

    public function test_a_missing_class_is_flagged_but_does_not_block_calculation(): void
    {
        // The engine derives students from entries, not from the class scope,
        // so an assessment with marks but no class attached must still run.
        $assessment = $this->make();
        $subject = AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => $this->subjectId, 'full_marks' => 100,
        ]);
        $student = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => $this->classId]);
        app(\App\Services\Assessment\EntryService::class)->record(
            $subject, $student->id, 80.0, \App\Enums\EntryStatus::Entered, $this->admin
        );

        $check = app(ReadinessService::class)->check($assessment->fresh());
        $labels = array_column($check['blockers'], 'label');

        $this->assertContains('No classes selected', $labels);
        $this->assertNull(app(ReadinessService::class)->blockingReason($assessment->fresh()));
    }

    public function test_the_detail_page_shows_the_checklist(): void
    {
        $assessment = $this->make(AssessmentType::Combined);

        $this->actingAs($this->admin)
            ->get($this->url($assessment))
            ->assertOk()
            ->assertSee('Not ready yet')
            ->assertSee('No classes selected');
    }

    // ── Class scoping from the detail page ───────────────────────────────────

    public function test_a_class_can_be_added_after_creation(): void
    {
        // Previously scope was settable only on the create form, so an
        // assessment created without one could not be repaired.
        $assessment = $this->make();

        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/scopes'), ['class_id' => $this->classId])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assessment_scopes', [
            'assessment_id' => $assessment->id, 'class_id' => $this->classId,
        ]);
    }

    public function test_the_same_class_cannot_be_added_twice(): void
    {
        $assessment = $this->make();
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $this->classId]);

        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/scopes'), ['class_id' => $this->classId])
            ->assertSessionHas('error');

        $this->assertSame(1, AssessmentScope::where('assessment_id', $assessment->id)->count());
    }

    public function test_a_section_cannot_be_added_when_the_whole_class_is_already_included(): void
    {
        $assessment = $this->make();
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $this->classId]);

        $sectionId = DB::table('class_sections')->insertGetId([
            'tenant_id' => $this->tenant->id, 'class_id' => $this->classId, 'name' => 'A',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Otherwise those students appear twice in the roster.
        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/scopes'), [
                'class_id' => $this->classId, 'section_id' => $sectionId,
            ])
            ->assertSessionHas('error');
    }

    public function test_a_class_from_another_school_is_rejected(): void
    {
        // Build ours FIRST: createTenant() leaves the tenancy context pointing
        // elsewhere, and Assessment::create() would then have no tenant_id.
        $assessment = $this->make();

        $beta = $this->createTenant('beta');
        $betaClass = DB::table('classes')->insertGetId([
            'tenant_id' => $beta->id, 'name' => '9', 'status' => 0, 'is_delete' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/scopes'), ['class_id' => $betaClass])
            ->assertSessionHasErrors('class_id');
    }

    // ── Subject mark scheme inherits from the subject master ─────────────────

    public function test_adding_a_subject_inherits_its_mark_scheme(): void
    {
        $assessment = $this->make();

        // Nothing but the subject is posted — the school already described it.
        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/subjects'), ['subject_id' => $this->subjectId])
            ->assertRedirect();

        $subject = AssessmentSubject::where('assessment_id', $assessment->id)->firstOrFail();

        // 75 theory + 25 practical, not a guessed 100.
        $this->assertSame('100.00', (string) $subject->full_marks);
        $this->assertSame('36.00', (string) $subject->pass_marks);   // 26 + 10

        $components = $subject->components->keyBy('component_type');
        $this->assertSame('75.00', (string) $components['theory']->full_marks);
        $this->assertSame('25.00', (string) $components['practical']->full_marks);
    }

    public function test_credit_hours_are_inherited_too(): void
    {
        $assessment = $this->make(AssessmentType::Semester);

        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/subjects'), ['subject_id' => $this->subjectId]);

        $subject = AssessmentSubject::where('assessment_id', $assessment->id)->firstOrFail();

        $this->assertSame('4.00', (string) $subject->credit_hours);   // 3 + 1
    }

    public function test_an_explicit_value_beats_the_inherited_one(): void
    {
        // An exam that differs from the subject's default is legitimate; the
        // inheritance fills gaps, it never overrides.
        $assessment = $this->make();

        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/subjects'), [
                'subject_id' => $this->subjectId,
                'full_marks' => 50,
                'theory_full' => 50,
            ]);

        $subject = AssessmentSubject::where('assessment_id', $assessment->id)->firstOrFail();

        $this->assertSame('50.00', (string) $subject->full_marks);
    }

    public function test_a_subject_marked_do_not_calculate_is_excluded_from_totals(): void
    {
        $excluded = DB::table('subjects')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Moral Education',
            'theory_full_marks' => 50, 'calculate_marks' => 0,
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $assessment = $this->make();

        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/subjects'), ['subject_id' => $excluded]);

        $subject = AssessmentSubject::where('assessment_id', $assessment->id)->firstOrFail();

        // The school said "record it, do not count it" once already.
        $this->assertFalse((bool) $subject->counts_toward_total);
        $this->assertFalse((bool) $subject->counts_toward_gpa);
        $this->assertFalse((bool) $subject->counts_toward_rank);
    }

    public function test_a_subject_from_another_school_is_rejected(): void
    {
        $assessment = $this->make();

        $beta = $this->createTenant('beta');
        $betaSubject = DB::table('subjects')->insertGetId([
            'tenant_id' => $beta->id, 'name' => 'Nepali', 'status' => 0, 'is_delete' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/subjects'), ['subject_id' => $betaSubject])
            ->assertSessionHasErrors('subject_id');
    }

    public function test_the_subject_picker_offers_only_subjects_not_already_added(): void
    {
        $assessment = $this->make();
        AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => $this->subjectId, 'full_marks' => 100,
        ]);

        $this->actingAs($this->admin)
            ->get($this->url($assessment))
            ->assertOk()
            // Already on the assessment, so it must not be offered again.
            ->assertDontSee('value="'.$this->subjectId.'" data-theory-full', false);
    }
}
