<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Subject allocation and the marks grid, through HTTP.
 *
 * The grid is where a teacher spends exam week, so what is proved here is that
 * the entry invariants survive the round trip: a blank cell stays "not
 * entered", absent never becomes zero, an over-max mark is refused without
 * discarding the rest of the class, and entry closes once results are verified.
 */
class AssessmentEntryHttpTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;
    private AssessmentSubject $subject;
    private AssessmentComponent $theory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        // These have to be REAL subjects now: an assessment subject is validated
        // against the school's subject master, and its mark scheme is inherited
        // from there rather than typed per exam.
        //   9  — theory + practical, to prove a split is honoured
        //   10 — theory only (practical 0), to prove no practical means no column
        //   11 — no marks at all, to prove pass marks may be omitted
        foreach ([
            [1,  'Maths',     75, 26, 25, 10],   // the subject setUp attaches below
            [9,  'Science',   75, 26, 25, 10],
            [10, 'Nepali',    50, 18, 0, 0],
            [11, 'Social',    0,  0,  0, 0],
        ] as [$id, $name, $tf, $tp, $pf, $pp]) {
            \Illuminate\Support\Facades\DB::table('subjects')->insert([
                'id' => $id, 'tenant_id' => $this->tenant->id, 'name' => $name,
                'theory_full_marks' => $tf, 'theory_pass_marks' => $tp,
                'practical_full_marks' => $pf, 'practical_pass_marks' => $pp,
                'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        $this->theory = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    private function student(int $roll): User
    {
        return $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => $roll,
        ]);
    }

    private function postRows(array $rows)
    {
        return $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->assessment->id.'/entry'),
            ['subject_id' => $this->subject->id, 'rows' => $rows]
        );
    }

    // ── The grid ────────────────────────────────────────────────────────────

    public function test_the_grid_lists_students_from_the_assessment_scope(): void
    {
        $student = $this->student(1);

        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/entry'))
            ->assertOk()
            ->assertSee('Marks Entry')
            ->assertSee($student->name)
            ->assertSee('Theory');
    }

    public function test_the_grid_redirects_when_no_subjects_exist(): void
    {
        $bare = Assessment::create(['name' => 'Empty']);

        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$bare->id.'/entry'))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    // ── Saving ──────────────────────────────────────────────────────────────

    public function test_marks_are_saved_through_the_grid(): void
    {
        $student = $this->student(1);

        $this->postRows([$student->id => ['c'.$this->theory->id => 60]])
            ->assertSessionHas('success');

        $entry = AssessmentEntry::forStudent($student->id)->firstOrFail();
        $this->assertEquals(60.0, (float) $entry->obtained);
        $this->assertSame(EntryStatus::Entered, $entry->status);
    }

    public function test_a_zero_is_saved_as_a_real_score(): void
    {
        $student = $this->student(1);

        $this->postRows([$student->id => ['c'.$this->theory->id => 0]]);

        $entry = AssessmentEntry::forStudent($student->id)->firstOrFail();
        $this->assertSame(EntryStatus::Entered, $entry->status);
        $this->assertEquals(0.0, (float) $entry->obtained);
    }

    public function test_a_blank_cell_is_recorded_as_not_entered(): void
    {
        $student = $this->student(1);

        $this->postRows([$student->id => ['c'.$this->theory->id => '']]);

        $entry = AssessmentEntry::forStudent($student->id)->firstOrFail();
        $this->assertSame(EntryStatus::NotEntered, $entry->status);
        $this->assertNull($entry->obtained);
    }

    public function test_absent_never_stores_a_value_even_if_one_is_posted(): void
    {
        $student = $this->student(1);

        // A stale number left in the cell must not become the absent student's mark.
        $this->postRows([$student->id => ['c'.$this->theory->id => 55, 'status' => 'absent']]);

        $entry = AssessmentEntry::forStudent($student->id)->firstOrFail();
        $this->assertSame(EntryStatus::Absent, $entry->status);
        $this->assertNull($entry->obtained);
    }

    public function test_an_over_maximum_mark_is_refused_without_losing_the_rest(): void
    {
        $good = $this->student(1);
        $bad  = $this->student(2);

        $this->postRows([
            $good->id => ['c'.$this->theory->id => 70],
            $bad->id  => ['c'.$this->theory->id => 999],
        ])->assertSessionHas('error');

        $this->assertEquals(70.0, (float) AssessmentEntry::forStudent($good->id)->first()->obtained,
            'a bad cell must not discard the rest of the class');
        $this->assertNull(AssessmentEntry::forStudent($bad->id)->first());
    }

    public function test_an_override_reason_allows_exceeding_the_maximum(): void
    {
        $student = $this->student(1);

        $this->postRows([$student->id => [
            'c'.$this->theory->id => 80,
            'override_reason'     => 'Board grace marks',
        ]])->assertSessionHas('success');

        $entry = AssessmentEntry::forStudent($student->id)->firstOrFail();
        $this->assertEquals(80.0, (float) $entry->obtained);
        $this->assertTrue($entry->wasOverridden());
    }

    public function test_entry_is_refused_once_results_are_verified(): void
    {
        $student = $this->student(1);
        $this->assessment->update(['status' => AssessmentStatus::Verified->value]);

        $response = $this->postRows([$student->id => ['c'.$this->theory->id => 60]]);

        $this->assertContains($response->status(), [403, 302]);
        $this->assertNull(AssessmentEntry::forStudent($student->id)->first());
    }

    // ── Subject allocation ──────────────────────────────────────────────────

    public function test_a_subject_can_be_added_with_a_theory_practical_split(): void
    {
        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->assessment->id.'/subjects'),
            [
                'subject_id' => 9, 'full_marks' => 100, 'pass_marks' => 35,
                'theory_full' => 75, 'practical_full' => 25,
            ]
        )->assertSessionHas('success');

        $subject = AssessmentSubject::where('subject_id', 9)->firstOrFail();
        $this->assertSame(2, $subject->components()->count());
        $this->assertEquals(100.0, $subject->effectiveFullMarks());
    }

    public function test_a_subject_without_a_practical_gets_no_practical_component(): void
    {
        // Subject 10 is theory-only in the subject master, so nothing supplies a
        // practical and no practical column appears.
        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->assessment->id.'/subjects'),
            ['subject_id' => 10, 'full_marks' => 50, 'theory_full' => 50]
        );

        $subject = AssessmentSubject::where('subject_id', 10)->firstOrFail();
        $this->assertSame(1, $subject->components()->count(), 'no practical means no practical column');
    }

    public function test_a_subject_with_a_practical_in_its_master_gets_one_without_retyping(): void
    {
        // Subject 9 is 75 theory + 25 practical in the master. Adding it with
        // nothing but its id must reproduce that split — the school described
        // this subject once already.
        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->assessment->id.'/subjects'),
            ['subject_id' => 9]
        )->assertSessionHas('success');

        $subject = AssessmentSubject::where('subject_id', 9)->firstOrFail();

        $this->assertSame(2, $subject->components()->count());
        $this->assertEquals(100.0, $subject->effectiveFullMarks());
        $this->assertEquals(36.0, (float) $subject->pass_marks);   // 26 + 10
    }

    public function test_pass_marks_may_be_omitted_when_adding_a_subject(): void
    {
        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->assessment->id.'/subjects'),
            ['subject_id' => 11, 'full_marks' => 100]
        )->assertSessionHas('success');

        $this->assertNull(AssessmentSubject::where('subject_id', 11)->firstOrFail()->pass_marks);
    }

    public function test_the_same_subject_cannot_be_added_twice(): void
    {
        $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->assessment->id.'/subjects'),
            ['subject_id' => 1, 'full_marks' => 100]
        )->assertSessionHas('error');

        $this->assertSame(1, AssessmentSubject::where('subject_id', 1)->count());
    }

    public function test_setup_cannot_be_changed_after_verification(): void
    {
        $this->assessment->update(['status' => AssessmentStatus::Verified->value]);

        $response = $this->actingAs($this->admin)->post(
            $this->url('admin/assessment/'.$this->assessment->id.'/subjects'),
            ['subject_id' => 12, 'full_marks' => 100]
        );

        $this->assertContains($response->status(), [403, 302]);
        $this->assertNull(AssessmentSubject::where('subject_id', 12)->first());
    }
}
