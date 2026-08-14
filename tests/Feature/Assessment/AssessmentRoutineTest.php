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
use App\Services\Assessment\SubjectSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The exam routine, built the way a school builds one.
 *
 * What this replaces: V2 asked for an *assessment subject*, so the schedule
 * screen was useless until subjects had been added by hand — one at a time,
 * eighty of them for ten classes — and then scheduled one form submission per
 * paper. V1 asked for exam → class → section and showed that class's subjects
 * as a grid.
 *
 * So the properties that matter here are: subjects come from the class, the
 * whole routine saves in one request, and one clashing row never discards the
 * rest of the timetable.
 */
class AssessmentRoutineTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;
    private int $classId;
    private int $sectionId;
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
        $this->sectionId = DB::table('class_sections')->insertGetId([
            'tenant_id' => $tid, 'class_id' => $this->classId, 'name' => 'A',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // The school's subject master, and the class→subject mapping it keeps.
        foreach ([
            ['Maths',   75, 26, 25, 10],
            ['Nepali',  100, 35, 0, 0],
            ['Science', 75, 26, 25, 10],
        ] as [$name, $tf, $tp, $pf, $pp]) {
            $id = DB::table('subjects')->insertGetId([
                'tenant_id' => $tid, 'name' => $name,
                'theory_full_marks' => $tf, 'theory_pass_marks' => $tp,
                'practical_full_marks' => $pf, 'practical_pass_marks' => $pp,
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

        $this->assessment = Assessment::create([
            'name' => 'First Terminal', 'status' => AssessmentStatus::Draft->value,
        ]);
        AssessmentScope::create([
            'assessment_id' => $this->assessment->id, 'class_id' => $this->classId,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function url(string $path = ''): string
    {
        return $this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.$path);
    }

    // ── Subjects come from the class ─────────────────────────────────────────

    public function test_the_classs_subjects_are_offered(): void
    {
        $available = app(SubjectSyncService::class)->available($this->assessment);

        $this->assertCount(3, $available);
        $this->assertEqualsCanonicalizing(
            ['Maths', 'Nepali', 'Science'],
            $available->pluck('subject_name')->all()
        );
    }

    public function test_syncing_adds_them_with_their_mark_scheme(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('/subjects/sync'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $subjects = AssessmentSubject::where('assessment_id', $this->assessment->id)
            ->with('components')->get()->keyBy('subject_id');

        $this->assertCount(3, $subjects);

        // 75 theory + 25 practical, from the subject's own setup — not a guess.
        $maths = $subjects[$this->subjectIds['Maths']];
        $this->assertEquals(100.0, (float) $maths->full_marks);
        $this->assertEquals(36.0, (float) $maths->pass_marks);
        $this->assertSame(2, $maths->components->count());

        // Nepali is theory-only, so it gets no practical column.
        $nepali = $subjects[$this->subjectIds['Nepali']];
        $this->assertSame(1, $nepali->components->count());
        $this->assertEquals(100.0, (float) $nepali->full_marks);
    }

    public function test_syncing_twice_adds_nothing_the_second_time(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'))
            ->assertSessionHas('error');   // "no new subjects"

        $this->assertSame(3, AssessmentSubject::where('assessment_id', $this->assessment->id)->count());
    }

    public function test_a_subject_added_by_hand_is_not_duplicated_by_a_sync(): void
    {
        AssessmentSubject::create([
            'assessment_id' => $this->assessment->id,
            'subject_id'    => $this->subjectIds['Maths'],
            'full_marks'    => 50,          // deliberately different
        ]);

        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));

        $maths = AssessmentSubject::where('assessment_id', $this->assessment->id)
            ->where('subject_id', $this->subjectIds['Maths'])->get();

        $this->assertCount(1, $maths);
        // The hand-set value survives — a sync fills gaps, it never overwrites.
        $this->assertEquals(50.0, (float) $maths->first()->full_marks);
    }

    public function test_an_assessment_with_no_classes_offers_nothing(): void
    {
        $orphan = Assessment::create(['name' => 'No classes', 'status' => 'draft']);

        $this->assertTrue(app(SubjectSyncService::class)->available($orphan)->isEmpty());
    }

    // ── The routine grid ─────────────────────────────────────────────────────

    public function test_the_routine_screen_lists_one_row_per_subject(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));

        $this->actingAs($this->admin)->get($this->url('/schedule'))
            ->assertOk()
            ->assertSee('Exam Schedule')
            ->assertSee('Maths')
            ->assertSee('Nepali')
            ->assertSee('Science');
    }

    public function test_the_routine_screen_offers_the_classs_subjects_when_none_are_added(): void
    {
        // This is the state the user hit: a fresh assessment, and a screen that
        // asked for a subject without offering any.
        $this->actingAs($this->admin)->get($this->url('/schedule'))
            ->assertOk()
            ->assertSee('are not on the assessment yet')
            ->assertSee('Add them all');
    }

    public function test_the_whole_routine_saves_in_one_request(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));
        $subjects = AssessmentSubject::where('assessment_id', $this->assessment->id)->get();

        $rows = [];
        $day = 0;
        foreach ($subjects as $subject) {
            $rows[$subject->id] = [
                'session_date' => now()->addDays(++$day)->toDateString(),
                'starts_at'    => '10:00',
                'ends_at'      => '13:00',
            ];
        }

        $this->actingAs($this->admin)
            ->post($this->url('/schedule/routine'), ['rows' => $rows])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Three papers, one request — where V2 previously needed three.
        $this->assertSame(3, ExamSession::where('assessment_id', $this->assessment->id)->count());
    }

    public function test_a_blank_row_is_simply_not_scheduled(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));
        $subjects = AssessmentSubject::where('assessment_id', $this->assessment->id)->get();

        $rows = [
            $subjects[0]->id => [
                'session_date' => now()->addDay()->toDateString(),
                'starts_at' => '10:00', 'ends_at' => '13:00',
            ],
            // The rest left blank — a routine is built over several sittings.
            $subjects[1]->id => ['session_date' => '', 'starts_at' => '', 'ends_at' => ''],
        ];

        $this->actingAs($this->admin)
            ->post($this->url('/schedule/routine'), ['rows' => $rows])
            ->assertSessionHas('success');

        $this->assertSame(1, ExamSession::where('assessment_id', $this->assessment->id)->count());
    }

    public function test_one_clashing_row_does_not_discard_the_others(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));
        $subjects = AssessmentSubject::where('assessment_id', $this->assessment->id)->get();
        $hall = ExamHall::create(['hall_no' => 'Hall A', 'no_of_seats' => 40, 'status' => 1]);
        $date = now()->addDays(3)->toDateString();

        // Two papers, same hall, same hour — the second must fail alone.
        $rows = [
            $subjects[0]->id => ['session_date' => $date, 'starts_at' => '10:00', 'ends_at' => '13:00', 'exam_hall_id' => $hall->id],
            $subjects[1]->id => ['session_date' => $date, 'starts_at' => '11:00', 'ends_at' => '14:00', 'exam_hall_id' => $hall->id],
            $subjects[2]->id => ['session_date' => now()->addDays(4)->toDateString(), 'starts_at' => '10:00', 'ends_at' => '13:00'],
        ];

        $this->actingAs($this->admin)
            ->post($this->url('/schedule/routine'), ['rows' => $rows])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'could not be scheduled'));

        // Two saved, one refused — not zero.
        $this->assertSame(2, ExamSession::where('assessment_id', $this->assessment->id)->count());
    }

    public function test_saving_again_moves_a_sitting_rather_than_duplicating_it(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));
        $subject = AssessmentSubject::where('assessment_id', $this->assessment->id)->first();

        $first = ['rows' => [$subject->id => [
            'session_date' => now()->addDay()->toDateString(), 'starts_at' => '10:00', 'ends_at' => '13:00',
        ]]];
        $this->actingAs($this->admin)->post($this->url('/schedule/routine'), $first);

        $moved = now()->addDays(5)->toDateString();
        $this->actingAs($this->admin)->post($this->url('/schedule/routine'), ['rows' => [$subject->id => [
            'session_date' => $moved, 'starts_at' => '14:00', 'ends_at' => '17:00',
        ]]])->assertSessionHas('success');

        $sessions = ExamSession::where('assessment_id', $this->assessment->id)->get();

        $this->assertCount(1, $sessions, 'rescheduling must move the sitting, not stack a second one');
        $this->assertSame($moved, $sessions->first()->session_date->toDateString());
        $this->assertSame('14:00:00', $sessions->first()->starts_at);
    }

    public function test_a_paper_can_be_moved_by_an_hour_without_clashing_with_itself(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));
        $subject = AssessmentSubject::where('assessment_id', $this->assessment->id)->first();
        $hall = ExamHall::create(['hall_no' => 'Hall B', 'no_of_seats' => 40, 'status' => 1]);
        $date = now()->addDays(2)->toDateString();

        $this->actingAs($this->admin)->post($this->url('/schedule/routine'), ['rows' => [$subject->id => [
            'session_date' => $date, 'starts_at' => '10:00', 'ends_at' => '13:00', 'exam_hall_id' => $hall->id,
        ]]]);

        // Overlaps its own previous slot in the same hall — must still succeed.
        $this->actingAs($this->admin)->post($this->url('/schedule/routine'), ['rows' => [$subject->id => [
            'session_date' => $date, 'starts_at' => '11:00', 'ends_at' => '14:00', 'exam_hall_id' => $hall->id,
        ]]])->assertSessionHas('success');

        $this->assertSame('11:00:00', ExamSession::where('assessment_id', $this->assessment->id)->first()->starts_at);
    }

    // ── Nepali dates ─────────────────────────────────────────────────────────

    public function test_the_routine_form_uses_the_schools_bs_date_input(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));

        $this->actingAs($this->admin)->get($this->url('/schedule'))
            ->assertOk()
            // The existing component, not a second date system: it shows B.S.
            // and submits A.D. in a hidden field of the same name.
            ->assertSee('Date (B.S.)')
            ->assertSee('NepaliFunctions.BS2AD', false);
    }

    public function test_dates_are_stored_in_ad_however_they_are_displayed(): void
    {
        // Storage must stay A.D. — every query, report and the mobile API
        // depend on it. B.S. is a display and input concern only.
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));
        $subject = AssessmentSubject::where('assessment_id', $this->assessment->id)->first();
        $date = now()->addDays(7)->toDateString();

        $this->actingAs($this->admin)->post($this->url('/schedule/routine'), ['rows' => [$subject->id => [
            'session_date' => $date, 'starts_at' => '10:00', 'ends_at' => '13:00',
        ]]]);

        $this->assertDatabaseHas('exam_sessions', [
            'assessment_id' => $this->assessment->id,
            'session_date'  => $date,
        ]);
    }

    // ── The schedule hub ─────────────────────────────────────────────────────

    public function test_the_schedule_hub_lists_upcoming_sittings(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));
        $subject = AssessmentSubject::where('assessment_id', $this->assessment->id)->first();

        $this->actingAs($this->admin)->post($this->url('/schedule/routine'), ['rows' => [$subject->id => [
            'session_date' => now()->addDays(3)->toDateString(), 'starts_at' => '10:00', 'ends_at' => '13:00',
        ]]]);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/schedule'))
            ->assertOk()
            ->assertSee('Exam Schedule')
            ->assertSee('Maths');
    }

    public function test_the_schedule_hub_flags_assessments_with_no_routine(): void
    {
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/schedule'))
            ->assertOk()
            ->assertSee('have subjects but no routine')
            ->assertSee('First Terminal');
    }

    public function test_staff_without_the_exams_right_cannot_save_a_routine(): void
    {
        // Building the routine is setup, which the policy gates on `exams` —
        // the same right V1 required. Someone holding only `result` (a reader
        // of published results) must not be able to move the timetable.
        $teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['result'],
        ]);
        $this->actingAs($this->admin)->post($this->url('/subjects/sync'));
        $subject = AssessmentSubject::where('assessment_id', $this->assessment->id)->first();

        $this->actingAs($teacher)->post($this->url('/schedule/routine'), ['rows' => [$subject->id => [
            'session_date' => now()->addDay()->toDateString(), 'starts_at' => '10:00', 'ends_at' => '13:00',
        ]]])->assertForbidden();

        $this->assertSame(0, ExamSession::where('assessment_id', $this->assessment->id)->count());
    }

    public function test_another_school_cannot_reach_this_routine(): void
    {
        $beta = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $response = $this->actingAs($betaAdmin)
            ->get($this->tenantUrl($beta, 'admin/assessment/'.$this->assessment->id.'/schedule'));

        $this->assertContains($response->status(), [403, 404, 302]);
    }
}
