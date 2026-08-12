<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\ExamSession;
use App\Models\ExamHall;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Per-subject mark-entry authorization, the Cancel action, and Setup's
 * ownership of halls, mark distributions and the grading builder.
 *
 * The authorization half closes a real regression against V1. V1 shipped two
 * mark registers — an admin one showing every subject, and a teacher one scoped
 * to the classes and subjects that teacher was assigned. V2 shipped only the
 * admin grid, so any holder of the `exams` permission could enter marks for a
 * paper they do not teach.
 */
class AssessmentSubjectScopeTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $mathsTeacher;
    private Assessment $assessment;
    private AssessmentSubject $maths;
    private AssessmentSubject $science;
    private int $classId;
    private int $sectionId;
    private int $mathsId;
    private int $scienceId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $tid = $this->tenant->id;
        $now = now();

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        // classes / sections / subjects are real FK targets here — the
        // timetable row that carries the teaching assignment references all
        // three, so they have to exist rather than be invented ids.
        $this->classId = DB::table('classes')->insertGetId([
            'tenant_id' => $tid, 'name' => '7', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->sectionId = DB::table('class_sections')->insertGetId([
            'tenant_id' => $tid, 'class_id' => $this->classId, 'name' => 'A',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->mathsId = DB::table('subjects')->insertGetId([
            'tenant_id' => $tid, 'name' => 'Maths', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->scienceId = DB::table('subjects')->insertGetId([
            'tenant_id' => $tid, 'name' => 'Science', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->mathsTeacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams'],
        ]);

        $this->assessment = Assessment::create([
            'name' => 'First Terminal', 'status' => AssessmentStatus::Draft->value,
        ]);
        AssessmentScope::create([
            'assessment_id' => $this->assessment->id, 'class_id' => $this->classId,
        ]);

        $this->maths = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => $this->mathsId, 'full_marks' => 100,
        ]);
        $this->science = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => $this->scienceId, 'full_marks' => 100,
        ]);

        // Subject-level teaching assignment lives on the timetable, not on
        // assign_class_teachers (which is class/section level only).
        $weekId = DB::table('weeks')->where('name', 'Sunday')->value('id')
            ?? DB::table('weeks')->insertGetId(['name' => 'Sunday', 'created_at' => $now, 'updated_at' => $now]);

        DB::table('class_subject_timetables')->insert([
            'tenant_id'  => $tid,
            'class_id'   => $this->classId,
            'section_id' => $this->sectionId,
            'subject_id' => $this->mathsId,   // maths only — never science
            'teacher_id' => $this->mathsTeacher->id,
            'week_id'    => $weekId,
            'start_time' => '10:00:00',
            'end_time'   => '10:45:00',
            'is_delete'  => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, 'admin/assessment/'.$path);
    }

    // ── The policy ───────────────────────────────────────────────────────────

    public function test_a_teacher_may_enter_the_subject_they_teach(): void
    {
        $this->assertTrue($this->mathsTeacher->can('enterMarksForSubject', $this->maths));
    }

    public function test_a_teacher_may_not_enter_a_subject_they_do_not_teach(): void
    {
        $this->assertFalse($this->mathsTeacher->can('enterMarksForSubject', $this->science));
    }

    public function test_the_authority_tier_may_enter_every_subject(): void
    {
        // An exam coordinator entering a missing mark at midnight is real and
        // legitimate; blocking it pushes schools back to sharing the admin login.
        $this->assertTrue($this->admin->can('enterMarksForSubject', $this->maths));
        $this->assertTrue($this->admin->can('enterMarksForSubject', $this->science));
    }

    public function test_a_class_teacher_may_enter_every_subject_of_their_own_class(): void
    {
        $classTeacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams'],
        ]);
        DB::table('assign_class_teachers')->insert([
            'tenant_id'  => $this->tenant->id,
            'class_id'   => $this->classId,
            'section_id' => $this->sectionId,
            'teacher_id' => $classTeacher->id,
            'status'     => 0,
            'is_delete'  => 0,
            'created_by' => $this->admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue($classTeacher->can('enterMarksForSubject', $this->science));
    }

    public function test_nobody_may_enter_a_locked_assessment(): void
    {
        $this->assessment->forceFill(['status' => AssessmentStatus::Published->value])->save();
        $this->maths->refresh()->load('assessment');

        $this->assertFalse($this->admin->can('enterMarksForSubject', $this->maths->fresh()));
    }

    // ── The screens ──────────────────────────────────────────────────────────

    public function test_the_entry_grid_offers_a_teacher_only_their_own_subjects(): void
    {
        $response = $this->actingAs($this->mathsTeacher)
            ->get($this->url($this->assessment->id.'/entry'))
            ->assertOk();

        // The subject picker must not advertise a paper they cannot open.
        $response->assertDontSee('subject='.$this->science->id, false);
    }

    public function test_a_teacher_asking_for_someone_elses_subject_gets_a_404(): void
    {
        // 404 rather than 403: probing ids should not reveal which subjects
        // exist in the assessment.
        $this->actingAs($this->mathsTeacher)
            ->get($this->url($this->assessment->id.'/entry').'?subject='.$this->science->id)
            ->assertNotFound();
    }

    public function test_posting_marks_for_an_unassigned_subject_is_refused(): void
    {
        // The real gate: hiding an <option> stops nobody who can post a form.
        $student = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => $this->classId, 'section_id' => $this->sectionId]);

        $this->actingAs($this->mathsTeacher)
            ->post($this->url($this->assessment->id.'/entry'), [
                'subject_id' => $this->science->id,
                'rows'       => [$student->id => ['value' => 90]],
            ])
            ->assertForbidden();
    }

    public function test_a_teacher_can_still_post_marks_for_their_own_subject(): void
    {
        $student = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => $this->classId, 'section_id' => $this->sectionId]);

        $this->actingAs($this->mathsTeacher)
            ->post($this->url($this->assessment->id.'/entry'), [
                'subject_id' => $this->maths->id,
                'rows'       => [$student->id => ['value' => 90]],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('assessment_entries', [
            'assessment_subject_id' => $this->maths->id,
            'student_id'            => $student->id,
        ]);
    }

    public function test_the_marks_hub_shows_a_teacher_only_their_own_papers(): void
    {
        $this->actingAs($this->mathsTeacher)
            ->get($this->url('marks'))
            ->assertOk()
            // Subject #2 is science — not theirs, so it is not their queue.
            ->assertDontSee('subject='.$this->science->id, false);
    }

    // ── Cancel ───────────────────────────────────────────────────────────────

    public function test_an_admin_can_cancel_an_assessment_and_it_stays_on_the_record(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url($this->assessment->id.'/cancel'), ['reason' => 'Paper postponed by the board'])
            ->assertRedirect();

        // Cancelled, not deleted: the row and its audit trail survive.
        $this->assertDatabaseHas('assessments', [
            'id' => $this->assessment->id, 'status' => 'cancelled', 'is_delete' => 0,
        ]);
    }

    public function test_cancelling_requires_a_reason(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url($this->assessment->id.'/cancel'), ['reason' => ''])
            ->assertSessionHasErrors('reason');
    }

    public function test_a_teacher_cannot_cancel_an_assessment(): void
    {
        // Governance refusals come back as a redirect carrying an error, the
        // same as every other lifecycle action — the service is the gate, so
        // the shape is consistent rather than a bare 403 from one action.
        $this->actingAs($this->mathsTeacher)
            ->post($this->url($this->assessment->id.'/cancel'), ['reason' => 'Because I said so'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('assessments', [
            'id' => $this->assessment->id, 'status' => 'draft',
        ]);
    }

    // ── Setup owns what the engine needs ─────────────────────────────────────

    public function test_setup_can_create_and_delete_an_exam_hall(): void
    {
        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/setup-halls'), [
                'hall_no' => 'Hall A', 'no_of_seats' => 40,
            ])->assertRedirect();

        $hall = ExamHall::where('hall_no', 'Hall A')->firstOrFail();

        $this->actingAs($this->admin)
            ->delete($this->tenantUrl($this->tenant, 'admin/assessment/setup-halls/'.$hall->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('exam_halls', ['id' => $hall->id]);
    }

    public function test_a_hall_used_by_a_session_cannot_be_deleted(): void
    {
        $hall = ExamHall::create(['hall_no' => 'Hall B', 'no_of_seats' => 30, 'status' => 1]);
        ExamSession::create([
            'assessment_id'         => $this->assessment->id,
            'assessment_subject_id' => $this->maths->id,
            'session_date'          => now()->addWeek()->toDateString(),
            'starts_at'             => '10:00:00',
            'ends_at'               => '13:00:00',
            'exam_hall_id'          => $hall->id,
        ]);

        $this->actingAs($this->admin)
            ->delete($this->tenantUrl($this->tenant, 'admin/assessment/setup-halls/'.$hall->id))
            ->assertRedirect();

        // Deleting it would leave a scheduled session naming a room that no
        // longer exists, and a printed seat plan nobody could explain.
        $this->assertDatabaseHas('exam_halls', ['id' => $hall->id]);
    }

    public function test_setup_can_create_a_mark_distribution(): void
    {
        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/setup-distributions'), [
                'name' => 'Theory', 'component' => 'theory', 'full_marks' => 75, 'pass_marks' => 26,
            ])->assertRedirect();

        $this->assertDatabaseHas('exam_mark_distributions', ['name' => 'Theory', 'component' => 'theory']);
    }

    public function test_setup_screens_are_admin_only(): void
    {
        foreach ([
            'admin/assessment/setup-halls',
            'admin/assessment/setup-distributions',
        ] as $path) {
            $this->actingAs($this->mathsTeacher)
                ->post($this->tenantUrl($this->tenant, $path), [])
                ->assertForbidden();
        }
    }

    // ── V2 no longer depends on a V1 screen ──────────────────────────────────

    public function test_the_grading_builder_has_a_v2_home(): void
    {
        // Setup used to link at admin/examination/grading-system, which meant
        // the new engine could not be configured without a V1 screen.
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/setup/grading-system'))
            ->assertOk();
    }

    public function test_the_old_grading_url_redirects_rather_than_breaking(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/examination/grading-system'))
            ->assertRedirect('/admin/assessment/setup/grading-system');
    }

    public function test_setup_lists_halls_and_distributions(): void
    {
        ExamHall::create(['hall_no' => 'Main Hall', 'no_of_seats' => 60, 'status' => 1]);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/setup'))
            ->assertOk()
            ->assertSee('Exam halls')
            ->assertSee('Main Hall')
            ->assertSee('Mark distribution');
    }
}
