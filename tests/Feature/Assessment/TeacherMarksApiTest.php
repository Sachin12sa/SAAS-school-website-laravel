<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Marks entry from a phone.
 *
 * A Nepali school's teachers frequently have a phone and no laptop, and the
 * papers get marked at home. This is the same job the web grid does.
 *
 * What these tests are really protecting is that it is the SAME job: the
 * endpoint reuses AssessmentPolicy for who, and EntryService for what, so the
 * phone cannot develop its own idea of what a mark means. Every invariant
 * checked here is checked on the web too — deliberately, because a second
 * surface is exactly where they quietly diverge.
 */
class TeacherMarksApiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $teacher;
    private User $student;
    private Assessment $assessment;
    private AssessmentSubject $subject;
    private AssessmentComponent $theory;
    private AssessmentComponent $practical;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        DB::table('classes')->insert([
            'id' => 7, 'tenant_id' => $this->tenant->id, 'name' => 'Class 7',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('subjects')->insert([
            'id' => 1, 'tenant_id' => $this->tenant->id, 'name' => 'Science',
            'theory_full_marks' => 75, 'theory_pass_marks' => 27,
            'practical_full_marks' => 25, 'practical_pass_marks' => 8,
            'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 1, 'full_marks' => 100, 'pass_marks' => 35,
        ]);
        $this->theory = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75, 'pass_marks' => 27, 'sort_order' => 1,
        ]);
        $this->practical = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Practical',
            'component_type' => 'practical', 'full_marks' => 25, 'pass_marks' => 8, 'sort_order' => 2,
        ]);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1, 'admission_number' => 'ADM-1',
        ]);

        $this->teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['assessment_marks'],
        ]);

        // A subject teacher is one who teaches it on the timetable.
        $weekId = DB::table('weeks')->where('name', 'Sunday')->value('id')
            ?? DB::table('weeks')->insertGetId(['name' => 'Sunday', 'created_at' => now(), 'updated_at' => now()]);

        DB::table('class_subject_timetables')->insert([
            'tenant_id' => $this->tenant->id, 'class_id' => 7, 'section_id' => null,
            'subject_id' => 1, 'teacher_id' => $this->teacher->id, 'is_break' => 0,
            'week_id' => $weekId, 'start_time' => '10:00:00', 'end_time' => '10:45:00',
            'is_delete' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function api(string $path): string
    {
        return $this->tenantUrl($this->tenant, '/api/v1/'.$path);
    }

    private function asTeacher(): self
    {
        Sanctum::actingAs($this->teacher);

        return $this;
    }

    private function entry(AssessmentComponent $component): ?AssessmentEntry
    {
        return AssessmentEntry::where('assessment_component_id', $component->id)
            ->where('student_id', $this->student->id)
            ->first();
    }

    // ── What a teacher can see ───────────────────────────────────────────────

    public function test_a_teacher_sees_their_own_papers_with_progress(): void
    {
        $papers = $this->asTeacher()
            ->getJson($this->api('assessments/teacher/papers'))
            ->assertOk()
            ->json('data.papers');

        $this->assertCount(1, $papers);
        $this->assertSame('Science', $papers[0]['subject_name']);
        $this->assertSame(1, $papers[0]['students']);
        // Nothing typed yet — and a teacher with eight subjects needs to see
        // which one is still outstanding.
        $this->assertSame(0, $papers[0]['entered']);
    }

    public function test_a_teacher_does_not_see_somebody_elses_paper(): void
    {
        $stranger = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['assessment_marks'],
        ]);

        Sanctum::actingAs($stranger);

        $this->assertEmpty(
            $this->getJson($this->api('assessments/teacher/papers'))->assertOk()->json('data.papers')
        );
    }

    public function test_the_roster_returns_one_field_per_component(): void
    {
        // The components ARE the fields, however many there are. A paper marked
        // Theory + Internal + Attendance is three, not two plus a compromise.
        $res = $this->asTeacher()
            ->getJson($this->api('assessments/teacher/roster?subject_id='.$this->subject->id))
            ->assertOk();

        $this->assertSame(['Theory', 'Practical'], array_column($res->json('data.components'), 'name'));
        $this->assertCount(1, $res->json('data.students'));
        $this->assertSame('ADM-1', $res->json('data.students.0.admission_number'));
    }

    public function test_the_roster_carries_marks_already_entered(): void
    {
        app(EntryService::class)->record($this->theory, $this->student->id, 60.0, EntryStatus::Entered, $this->admin);

        $marks = $this->asTeacher()
            ->getJson($this->api('assessments/teacher/roster?subject_id='.$this->subject->id))
            ->assertOk()
            ->json('data.students.0.marks');

        $this->assertEqualsWithDelta(60.0, $marks['c'.$this->theory->id], 0.01);
        // Never typed is null, not 0 — the distinction the whole module rests on.
        $this->assertNull($marks['c'.$this->practical->id]);
    }

    public function test_another_teachers_roster_is_refused(): void
    {
        $stranger = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['assessment_marks'],
        ]);
        Sanctum::actingAs($stranger);

        $this->getJson($this->api('assessments/teacher/roster?subject_id='.$this->subject->id))
            ->assertStatus(403);
    }

    // ── Saving ───────────────────────────────────────────────────────────────

    public function test_marks_save_without_touching_the_status_field(): void
    {
        // The bug that cost a term's marks on the web: reading status first,
        // which defaults to "not entered", threw away everything typed and
        // reported success. It must not be reintroduced on a second surface.
        $this->asTeacher()
            ->postJson($this->api('assessments/teacher/marks'), [
                'subject_id' => $this->subject->id,
                'rows' => [[
                    'student_id' => $this->student->id,
                    'status'     => 'not_entered',
                    'marks'      => ['c'.$this->theory->id => 61, 'c'.$this->practical->id => 20],
                ]],
            ])
            ->assertOk();

        $this->assertEqualsWithDelta(61.0, $this->entry($this->theory)->obtained, 0.01);
        $this->assertEqualsWithDelta(20.0, $this->entry($this->practical)->obtained, 0.01);
        $this->assertSame(EntryStatus::Entered, $this->entry($this->theory)->status);
    }

    public function test_absent_wins_over_a_number_left_in_the_field(): void
    {
        $this->asTeacher()
            ->postJson($this->api('assessments/teacher/marks'), [
                'subject_id' => $this->subject->id,
                'rows' => [[
                    'student_id' => $this->student->id,
                    'status'     => 'absent',
                    'marks'      => ['c'.$this->theory->id => 61],
                ]],
            ])
            ->assertOk();

        $entry = $this->entry($this->theory);
        $this->assertSame(EntryStatus::Absent, $entry->status);
        $this->assertNull($entry->obtained, 'An absence was recorded carrying a mark.');
    }

    public function test_a_mark_over_the_maximum_is_refused_without_losing_the_class(): void
    {
        $second = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 2,
        ]);

        $res = $this->asTeacher()
            ->postJson($this->api('assessments/teacher/marks'), [
                'subject_id' => $this->subject->id,
                'rows' => [
                    ['student_id' => $this->student->id, 'marks' => ['c'.$this->theory->id => 900]],
                    ['student_id' => $second->id,        'marks' => ['c'.$this->theory->id => 55]],
                ],
            ])
            ->assertOk();

        // One typo must not discard the other thirty-nine marks.
        $this->assertCount(1, $res->json('data.errors'));
        $this->assertEqualsWithDelta(55.0, AssessmentEntry::where('student_id', $second->id)
            ->where('assessment_component_id', $this->theory->id)->first()->obtained, 0.01);
    }

    public function test_a_locked_assessment_refuses_the_save(): void
    {
        $this->assessment->update(['entry_locked_at' => now()]);

        $this->asTeacher()
            ->postJson($this->api('assessments/teacher/marks'), [
                'subject_id' => $this->subject->id,
                'rows' => [['student_id' => $this->student->id, 'marks' => ['c'.$this->theory->id => 61]]],
            ])
            // Refused up front rather than attempted row by row. The policy
            // asks "may this person write to this paper right now", and a
            // closed assessment answers no once — which is a clearer thing to
            // show on a phone than forty identical per-row failures.
            ->assertStatus(403);

        $this->assertNull($this->entry($this->theory));
    }

    public function test_someone_elses_paper_cannot_be_written_to(): void
    {
        // The list endpoint hides it; that is a courtesy, not the control.
        $stranger = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['assessment_marks'],
        ]);
        Sanctum::actingAs($stranger);

        $this->postJson($this->api('assessments/teacher/marks'), [
            'subject_id' => $this->subject->id,
            'rows' => [['student_id' => $this->student->id, 'marks' => ['c'.$this->theory->id => 61]]],
        ])->assertStatus(403);

        $this->assertNull($this->entry($this->theory));
    }

    public function test_a_student_cannot_reach_the_teacher_endpoints(): void
    {
        Sanctum::actingAs($this->student);

        $this->getJson($this->api('assessments/teacher/papers'))->assertStatus(403);
    }
}
