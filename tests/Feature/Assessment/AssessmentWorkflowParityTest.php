<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\SubjectSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase 1 workflow parity — the two places V2 asked for more work than V1.
 *
 * 1. V1 set the mark scheme ONCE on the exam and every subject used it. A unit
 *    test out of 25 was one entry. V2 required it per subject, so a uniform
 *    assessment meant overriding every subject one at a time.
 *
 * 2. V1's marks register put EVERY subject on one grid — how an exam officer
 *    copying from paper works. V2 shipped only the per-subject grid, which is
 *    right for a subject teacher and slow for whoever enters the lot.
 *
 * Neither is a structural change. Both restore a V1 workflow on the V2 engine,
 * and neither weakens the per-subject authorization from increment 22.
 */
class AssessmentWorkflowParityTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private int $classId;
    private array $subjectIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $tid = $this->tenant->id;
        $now = now();

        $this->classId = DB::table('classes')->insertGetId([
            'tenant_id' => $tid, 'name' => '7', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // The school's standard: Maths is normally 75 + 25.
        foreach (['Maths', 'Nepali'] as $name) {
            $id = DB::table('subjects')->insertGetId([
                'tenant_id' => $tid, 'name' => $name,
                'theory_full_marks' => 75, 'theory_pass_marks' => 26,
                'practical_full_marks' => 25, 'practical_pass_marks' => 10,
                'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->subjectIds[$name] = $id;

            DB::table('class_subjects')->insert([
                'tenant_id' => $tid, 'class_id' => $this->classId, 'section_id' => null,
                'subject_id' => $id, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function make(array $overrides = []): Assessment
    {
        $a = Assessment::create(array_merge([
            'name' => 'Unit Test 1', 'status' => AssessmentStatus::Draft->value,
        ], $overrides));

        AssessmentScope::create(['assessment_id' => $a->id, 'class_id' => $this->classId]);

        return $a;
    }

    private function url(Assessment $a, string $path = ''): string
    {
        return $this->tenantUrl($this->tenant, 'admin/assessment/'.$a->id.$path);
    }

    /**
     * A register cell, keyed the way the screen posts it: c{componentId} when
     * the subject has components, `value` when it has none.
     */
    private function cell(AssessmentSubject $subject, $value, string $status = ''): array
    {
        $component = $subject->components->first();

        return $component
            ? ['c'.$component->id => $value, 'status' => $status]
            : ['value' => $value, 'status' => $status];
    }

    // ── 1. Assessment-level default mark scheme ──────────────────────────────

    public function test_no_default_scheme_means_subjects_keep_their_own_marks(): void
    {
        // The increment-23 behaviour must be unchanged when no default is set.
        $assessment = $this->make();

        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $maths = AssessmentSubject::where('assessment_id', $assessment->id)
            ->where('subject_id', $this->subjectIds['Maths'])->firstOrFail();

        $this->assertEquals(100.0, (float) $maths->full_marks);   // 75 + 25
    }

    public function test_a_default_scheme_applies_to_every_synced_subject(): void
    {
        // "This term's unit test is out of 25" — one entry, all subjects.
        $assessment = $this->make([
            'default_theory_full' => 25, 'default_theory_pass' => 9,
        ]);

        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $subjects = AssessmentSubject::where('assessment_id', $assessment->id)->with('components')->get();

        $this->assertCount(2, $subjects);
        foreach ($subjects as $subject) {
            $this->assertEquals(25.0, (float) $subject->full_marks,
                'the assessment default must beat the subject master');
            $this->assertSame(1, $subject->components->count(),
                'no practical in the default scheme means no practical column');
        }
    }

    public function test_the_default_scheme_also_applies_when_a_subject_is_added_by_hand(): void
    {
        $assessment = $this->make(['default_theory_full' => 40]);

        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects'), [
            'subject_id' => $this->subjectIds['Maths'],
        ]);

        $maths = AssessmentSubject::where('assessment_id', $assessment->id)->firstOrFail();

        $this->assertEquals(40.0, (float) $maths->full_marks);
    }

    public function test_an_explicit_value_still_beats_the_default_scheme(): void
    {
        // Precedence: form input > assessment default > subject master > 100.
        $assessment = $this->make(['default_theory_full' => 25]);

        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects'), [
            'subject_id'  => $this->subjectIds['Maths'],
            'theory_full' => 60,
            'full_marks'  => 60,
        ]);

        $this->assertEquals(60.0, (float) AssessmentSubject::where('assessment_id', $assessment->id)
            ->firstOrFail()->full_marks);
    }

    public function test_pass_marks_derive_at_the_nepali_rates_when_left_blank(): void
    {
        // 35% theory / 40% practical, exactly as V1's markScheme() did.
        $assessment = $this->make([
            'default_theory_full' => 80, 'default_practical_full' => 20,
        ]);

        $scheme = $assessment->defaultMarkScheme();

        $this->assertEquals(28.0, $scheme['theory_pass']);      // 80 × 0.35
        $this->assertEquals(8.0, $scheme['practical_pass']);    // 20 × 0.40
    }

    public function test_the_create_form_offers_the_default_scheme(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/create'))
            ->assertOk()
            ->assertSee('Default Mark Scheme')
            ->assertSee('name="default_theory_full"', false);
    }

    // ── 3. Section filter, description, date filter ──────────────────────────

    public function test_the_entry_grid_can_be_narrowed_to_one_section(): void
    {
        // V1's register had this and V2 did not: a 120-student class with three
        // sections was one unbroken list.
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $sectionA = DB::table('class_sections')->insertGetId([
            'tenant_id' => $this->tenant->id, 'class_id' => $this->classId, 'name' => 'A',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $sectionB = DB::table('class_sections')->insertGetId([
            'tenant_id' => $this->tenant->id, 'class_id' => $this->classId, 'name' => 'B',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => 'Sita', 'class_id' => $this->classId,
            'section_id' => $sectionA, 'roll_number' => 1,
        ]);
        $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => 'Hari', 'class_id' => $this->classId,
            'section_id' => $sectionB, 'roll_number' => 2,
        ]);

        $this->actingAs($this->admin)
            ->get($this->url($assessment, '/entry').'?section='.$sectionA)
            ->assertOk()
            ->assertSee('Sita')
            ->assertDontSee('Hari');
    }

    public function test_the_section_filter_narrows_but_never_widens_the_roster(): void
    {
        // Filtering to a section of a class the assessment does NOT cover must
        // not pull those students in.
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $otherClass = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '9', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherSection = DB::table('class_sections')->insertGetId([
            'tenant_id' => $this->tenant->id, 'class_id' => $otherClass, 'name' => 'Z',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => 'Outsider', 'class_id' => $otherClass,
            'section_id' => $otherSection, 'roll_number' => 9,
        ]);

        $this->actingAs($this->admin)
            ->get($this->url($assessment, '/entry').'?section='.$otherSection)
            ->assertOk()
            ->assertDontSee('Outsider');
    }

    public function test_a_description_can_be_recorded_and_is_shown(): void
    {
        // The column existed; the form never asked.
        $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, 'admin/assessment'),
            [
                'name' => 'Second Terminal', 'type' => 'examination',
                'description' => 'Covers chapters 1 to 6 only.',
            ]
        )->assertRedirect();

        $assessment = Assessment::where('name', 'Second Terminal')->firstOrFail();

        $this->assertSame('Covers chapters 1 to 6 only.', $assessment->description);

        $this->actingAs($this->admin)->get($this->url($assessment))
            ->assertOk()
            ->assertSee('Covers chapters 1 to 6 only.');
    }

    public function test_the_assessment_list_can_be_filtered_by_date(): void
    {
        $this->make(['name' => 'Old exam', 'start_date' => '2024-01-10']);
        $this->make(['name' => 'Recent exam', 'start_date' => '2026-06-10']);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment').'?from=2026-01-01')
            ->assertOk()
            ->assertSee('Recent exam')
            ->assertDontSee('Old exam');
    }

    // ── One selector on every work screen ────────────────────────────────────

    public function test_all_three_work_screens_share_one_selector(): void
    {
        // Schedule, the register and the per-subject grid each invented their
        // own entry point, which is why moving between them felt like moving
        // between different products.
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        foreach ([
            '/schedule',
            '/entry',
            '/entry?all=1',
        ] as $path) {
            $this->actingAs($this->admin)->get($this->url($assessment, $path))
                ->assertOk()
                // The shared component's cascade — one endpoint, so a section
                // list can never contain another class's sections.
                ->assertSee('admin/examination/ajax/sections', false)
                ->assertSee('LoadSections', false);
        }
    }

    public function test_the_selector_offers_only_this_assessments_classes(): void
    {
        // Offering the whole school would let someone load a class the
        // assessment does not cover and conclude the roster was broken.
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        DB::table('classes')->insert([
            'tenant_id' => $this->tenant->id, 'name' => 'Class 12 Not Scoped',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)->get($this->url($assessment, '/entry').'?all=1')
            ->assertOk()
            ->assertDontSee('Class 12 Not Scoped');
    }

    public function test_the_register_can_be_narrowed_to_one_class(): void
    {
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $other = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '8', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $other]);

        $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => 'SevenChild', 'class_id' => $this->classId, 'roll_number' => 1,
        ]);
        $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => 'EightChild', 'class_id' => $other, 'roll_number' => 2,
        ]);

        $this->actingAs($this->admin)
            ->get($this->url($assessment, '/entry').'?all=1&class='.$this->classId)
            ->assertOk()
            ->assertSee('SevenChild')
            ->assertDontSee('EightChild');
    }

    // ── Nepali dates everywhere ──────────────────────────────────────────────

    public function test_the_create_form_asks_for_dates_in_bikram_sambat(): void
    {
        // A Nepali school writes its exam dates in B.S.; a browser's dd/mm/yyyy
        // picker asks them to convert in their head.
        $response = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/create'))
            ->assertOk();

        $response->assertSee('(B.S.)', false);
        // No raw A.D. date input may remain on the form.
        $response->assertDontSee('<input type="date" name="start_date"', false);
        $response->assertDontSee('<input type="date" name="end_date"', false);
        $response->assertDontSee('<input type="date" name="result_date"', false);
    }

    public function test_a_bs_form_still_stores_ad(): void
    {
        // The component converts and submits A.D. in a hidden field of the same
        // name. Storage must not change — every query, report and the mobile
        // API depend on A.D.
        $this->actingAs($this->admin)->post(
            $this->tenantUrl($this->tenant, 'admin/assessment'),
            ['name' => 'Dated exam', 'type' => 'examination', 'start_date' => '2026-06-15']
        )->assertRedirect();

        $this->assertDatabaseHas('assessments', [
            'name' => 'Dated exam', 'start_date' => '2026-06-15',
        ]);
    }

    public function test_dates_are_displayed_through_the_schools_calendar_setting(): void
    {
        // bs_date() honours School Settings → calendar_system, so this is not
        // "force B.S." — it is "respect the school's choice", which a raw
        // ->format() never did.
        $assessment = $this->make(['start_date' => '2026-06-15']);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment'))
            ->assertOk()
            ->assertSee(bs_date('2026-06-15', 'd M Y'));
    }

    // ── 2. All-subjects marks register ───────────────────────────────────────

    public function test_the_register_shows_every_subject_on_one_grid(): void
    {
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));
        $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => 'Sita', 'class_id' => $this->classId, 'roll_number' => 1,
        ]);

        $this->actingAs($this->admin)->get($this->url($assessment, '/entry').'?all=1')
            ->assertOk()
            ->assertSee('Marks Register')
            ->assertSee('Maths')
            ->assertSee('Nepali')
            ->assertSee('Sita');
    }

    public function test_the_register_saves_every_subject_in_one_request(): void
    {
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $this->classId, 'roll_number' => 1,
        ]);
        $subjects = AssessmentSubject::where('assessment_id', $assessment->id)->get();

        $cells = [];
        foreach ($subjects as $i => $subject) {
            $cells[$student->id][$subject->id] = $this->cell($subject, 40 + $i);
        }

        $this->actingAs($this->admin)
            ->post($this->url($assessment, '/entry/all'), ['cells' => $cells])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(2, AssessmentEntry::where('assessment_id', $assessment->id)
            ->where('status', 'entered')->count());
    }

    public function test_a_blank_cell_in_the_register_never_becomes_a_zero(): void
    {
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $this->classId, 'roll_number' => 1,
        ]);
        $subject = AssessmentSubject::where('assessment_id', $assessment->id)->first();

        $this->actingAs($this->admin)->post($this->url($assessment, '/entry/all'), [
            'cells' => [$student->id => [$subject->id => $this->cell($subject, '')]],
        ]);

        $entry = AssessmentEntry::where('assessment_subject_id', $subject->id)->first();

        $this->assertSame('not_entered', $entry->status->value);
        $this->assertNull($entry->obtained);
    }

    public function test_an_over_maximum_cell_is_refused_without_losing_the_rest(): void
    {
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $this->classId, 'roll_number' => 1,
        ]);
        $subjects = AssessmentSubject::where('assessment_id', $assessment->id)->get();

        $this->actingAs($this->admin)->post($this->url($assessment, '/entry/all'), [
            'cells' => [$student->id => [
                $subjects[0]->id => $this->cell($subjects[0], 999),   // over max
                $subjects[1]->id => $this->cell($subjects[1], 45),    // fine
            ]],
        ])->assertSessionHas('error');

        // The good cell survived — one bad mark must not discard the register.
        $this->assertSame(1, AssessmentEntry::where('assessment_id', $assessment->id)
            ->where('status', 'entered')->count());
    }

    public function test_the_register_never_widens_a_teachers_authorization(): void
    {
        // The layout changes; the per-subject gate from increment 22 does not.
        $assessment = $this->make(['default_theory_full' => 50]);
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams'],
        ]);
        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $this->classId, 'roll_number' => 1,
        ]);
        $subject = AssessmentSubject::where('assessment_id', $assessment->id)->first();

        // This teacher teaches nothing, so every cell must be refused.
        $this->actingAs($teacher)->post($this->url($assessment, '/entry/all'), [
            'cells' => [$student->id => [$subject->id => $this->cell($subject, 40)]],
        ])->assertSessionHas('error', fn ($m) => str_contains($m, 'not assigned to'));

        $this->assertSame(0, AssessmentEntry::where('assessment_id', $assessment->id)
            ->where('status', 'entered')->count());
    }

    public function test_theory_and_practical_appear_side_by_side_like_v1(): void
    {
        // V1's register showed two chips per subject with a cell for each, and
        // labelled the second one "Internal" whatever it was actually called.
        // The register now prints each component's REAL name — "Practical" here,
        // and "Internal" or "Attendance" when a school's own mark scheme says
        // so. Showing "Internal" above a component named Practical was a label
        // V1 could afford because its schema had exactly two columns.
        $assessment = $this->make();   // no default → subjects keep 75 + 25
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));
        $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $this->classId, 'roll_number' => 1,
        ]);

        $this->actingAs($this->admin)->get($this->url($assessment, '/entry').'?all=1')
            ->assertOk()
            ->assertSee('Theory 75')
            ->assertSee('Practical 25')
            // Two components fit a column, so nothing is linked out.
            ->assertDontSee('their own grid');
    }

    public function test_both_components_save_from_the_register(): void
    {
        $assessment = $this->make();
        $this->actingAs($this->admin)->post($this->url($assessment, '/subjects/sync'));

        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $this->classId, 'roll_number' => 1,
        ]);
        $subject = AssessmentSubject::where('assessment_id', $assessment->id)
            ->with('components')->first();

        $theory    = $subject->components->firstWhere('component_type', 'theory');
        $practical = $subject->components->firstWhere('component_type', 'practical');

        $this->actingAs($this->admin)->post($this->url($assessment, '/entry/all'), [
            'cells' => [$student->id => [$subject->id => [
                'c'.$theory->id    => 60,
                'c'.$practical->id => 20,
                'status'           => '',
            ]]],
        ])->assertSessionHas('success');

        $this->assertSame(2, AssessmentEntry::where('assessment_subject_id', $subject->id)
            ->where('status', 'entered')->count());
    }
}
