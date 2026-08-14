<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\ExamSeatAllocation;
use App\Models\Assessment\ExamSession;
use App\Models\Assessment\ExamSessionAttendance;
use App\Models\ExamHall;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\ScheduleConflictException;
use App\Services\Assessment\ScheduleService;
use App\Services\Assessment\SeatingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Scheduling: sessions, conflicts, seats, exam-day attendance.
 *
 * The conflicts are the point — a student cannot sit two papers at once
 * (including two subjects of the same assessment), a hall cannot host two
 * sittings, an invigilator cannot supervise two rooms. And exam-day absences
 * flow into the marks grid as absent entries, never zeros.
 */
class AssessmentScheduleTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private ScheduleService $svc;
    private Assessment $assessment;
    private AssessmentSubject $maths;
    private AssessmentSubject $science;
    private ExamHall $hall;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->svc   = new ScheduleService();

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->maths = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        $this->science = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 2, 'full_marks' => 100,
        ]);

        $this->hall = ExamHall::create(['hall_no' => 'H1', 'no_of_seats' => 30, 'status' => 1]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function makeSession(AssessmentSubject $subject, array $overrides = []): ExamSession
    {
        return $this->svc->schedule($this->assessment, array_merge([
            'assessment_subject_id' => $subject->id,
            'session_date'          => '2083-01-05',
            'starts_at'             => '10:00',
            'ends_at'               => '13:00',
        ], $overrides), $this->admin);
    }

    // ── Conflicts ───────────────────────────────────────────────────────────

    public function test_a_session_is_scheduled_when_nothing_clashes(): void
    {
        $session = $this->makeSession($this->maths, ['exam_hall_id' => $this->hall->id]);

        $this->assertNotNull($session->id);
        $this->assertSame(1, ExamSession::count());
    }

    public function test_the_same_cohort_cannot_sit_two_papers_at_once(): void
    {
        $this->makeSession($this->maths);

        // Science for the SAME classes, overlapping time — the mistake schools
        // actually make when filling the routine.
        $this->expectException(ScheduleConflictException::class);
        $this->makeSession($this->science, ['starts_at' => '11:00', 'ends_at' => '14:00']);
    }

    public function test_back_to_back_sessions_do_not_conflict(): void
    {
        $this->makeSession($this->maths, ['starts_at' => '07:00', 'ends_at' => '10:00']);

        $second = $this->makeSession($this->science, ['starts_at' => '10:00', 'ends_at' => '13:00']);

        $this->assertNotNull($second->id, 'sharing a boundary minute is not an overlap');
    }

    public function test_different_days_do_not_conflict(): void
    {
        $this->makeSession($this->maths);

        $second = $this->makeSession($this->science, ['session_date' => '2083-01-06']);

        $this->assertNotNull($second->id);
    }

    public function test_a_hall_cannot_host_two_sittings_at_once(): void
    {
        // A different assessment for a DIFFERENT class — no student overlap,
        // but the same physical room.
        $other = Assessment::create(['name' => 'Other Terminal']);
        AssessmentScope::create(['assessment_id' => $other->id, 'class_id' => 8]);
        $otherSubject = AssessmentSubject::create([
            'assessment_id' => $other->id, 'subject_id' => 3, 'full_marks' => 100,
        ]);

        $this->makeSession($this->maths, ['exam_hall_id' => $this->hall->id]);

        try {
            (new ScheduleService())->schedule($other, [
                'assessment_subject_id' => $otherSubject->id,
                'session_date'          => '2083-01-05',
                'starts_at'             => '11:00',
                'ends_at'               => '14:00',
                'exam_hall_id'          => $this->hall->id,
            ]);
            $this->fail('the hall clash must be refused');
        } catch (ScheduleConflictException $e) {
            $this->assertStringContainsString('Hall H1', $e->conflicts[0]);
        }
    }

    public function test_an_invigilator_cannot_supervise_two_rooms_at_once(): void
    {
        $teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);

        $other = Assessment::create(['name' => 'Other Terminal']);
        AssessmentScope::create(['assessment_id' => $other->id, 'class_id' => 8]);
        $otherSubject = AssessmentSubject::create([
            'assessment_id' => $other->id, 'subject_id' => 3, 'full_marks' => 100,
        ]);

        $this->makeSession($this->maths, ['invigilator_id' => $teacher->id]);

        $this->expectException(ScheduleConflictException::class);
        (new ScheduleService())->schedule($other, [
            'assessment_subject_id' => $otherSubject->id,
            'session_date'          => '2083-01-05',
            'starts_at'             => '12:00',
            'ends_at'               => '15:00',
            'invigilator_id'        => $teacher->id,
        ]);
    }

    public function test_a_whole_class_scope_conflicts_with_a_section_of_that_class(): void
    {
        // First assessment covers all of class 7; the second only 7-A. They
        // still share students, so they still clash.
        $sectioned = Assessment::create(['name' => 'Section Test']);
        AssessmentScope::create(['assessment_id' => $sectioned->id, 'class_id' => 7, 'section_id' => 1]);
        $subject = AssessmentSubject::create([
            'assessment_id' => $sectioned->id, 'subject_id' => 4, 'full_marks' => 100,
        ]);

        $this->makeSession($this->maths);

        $this->expectException(ScheduleConflictException::class);
        (new ScheduleService())->schedule($sectioned, [
            'assessment_subject_id' => $subject->id,
            'session_date'          => '2083-01-05',
            'starts_at'             => '10:30',
            'ends_at'               => '12:00',
        ]);
    }

    public function test_every_conflict_is_reported_not_just_the_first(): void
    {
        $teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);
        $this->makeSession($this->maths, ['exam_hall_id' => $this->hall->id, 'invigilator_id' => $teacher->id]);

        $conflicts = $this->svc->conflictsFor(
            $this->assessment, '2083-01-05', '11:00', '14:00',
            $this->hall->id, $teacher->id,
        );

        $this->assertCount(3, $conflicts, 'hall + invigilator + students, all in one pass');
    }

    // ── Seating ─────────────────────────────────────────────────────────────

    public function test_seats_are_dealt_in_roll_order_and_rerunnable(): void
    {
        foreach ([3, 1, 2] as $roll) {
            $this->createTenantUser($this->tenant, [
                'user_type' => 3, 'class_id' => 7, 'roll_number' => $roll,
            ]);
        }
        $session = $this->makeSession($this->maths, ['exam_hall_id' => $this->hall->id]);

        $out = (new SeatingService())->allocate($session);
        $this->assertSame(3, $out['allocated']);

        $seats = ExamSeatAllocation::where('exam_session_id', $session->id)
            ->orderBy('seat_no')->with('student:id,roll_number')->get();
        $this->assertSame([1, 2, 3], $seats->pluck('student.roll_number')->map(fn ($r) => (int) $r)->all(),
            'seat 1 goes to roll 1');

        // Re-running re-deals rather than duplicating.
        (new SeatingService())->allocate($session->fresh());
        $this->assertSame(3, ExamSeatAllocation::where('exam_session_id', $session->id)->count());
    }

    public function test_seating_refuses_a_hall_that_is_too_small(): void
    {
        $tiny = ExamHall::create(['hall_no' => 'T1', 'no_of_seats' => 1, 'status' => 1]);
        foreach ([1, 2] as $roll) {
            $this->createTenantUser($this->tenant, [
                'user_type' => 3, 'class_id' => 7, 'roll_number' => $roll,
            ]);
        }
        $session = $this->makeSession($this->maths, ['exam_hall_id' => $tiny->id]);

        $this->expectException(ScheduleConflictException::class);
        (new SeatingService())->allocate($session);
    }

    // ── Exam-day attendance → marks grid ────────────────────────────────────

    public function test_applying_absences_records_absent_entries_never_zeros(): void
    {
        $present = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => 7, 'roll_number' => 1]);
        $away    = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => 7, 'roll_number' => 2]);
        $session = $this->makeSession($this->maths);

        $base = 'admin/assessment/'.$this->assessment->id.'/schedule/'.$session->id;

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, $base.'/attendance'), ['absent' => [$away->id]])
            ->assertSessionHas('success');

        $this->assertSame('absent', ExamSessionAttendance::where('student_id', $away->id)->first()->status);
        $this->assertSame('present', ExamSessionAttendance::where('student_id', $present->id)->first()->status);

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, $base.'/attendance/apply'))
            ->assertSessionHas('success');

        $entry = AssessmentEntry::forStudent($away->id)->firstOrFail();
        $this->assertSame(EntryStatus::Absent, $entry->status);
        $this->assertNull($entry->obtained, 'the absence lands as absent, never as a zero');
        $this->assertNull(AssessmentEntry::forStudent($present->id)->first(), 'present students are untouched');
    }

    // ── HTTP surface ────────────────────────────────────────────────────────

    public function test_the_schedule_page_renders_and_a_session_can_be_created(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/schedule'))
            // Class-first, and titled "Exam Schedule" as V1 called it — the
            // school knows that name. The single-session POST below is
            // unchanged and still supported.
            ->assertOk()->assertSee('Exam Schedule');

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/schedule'), [
                'assessment_subject_id' => $this->maths->id,
                'session_date'          => '2083-01-05',
                'starts_at'             => '10:00',
                'ends_at'               => '13:00',
            ])->assertSessionHas('success');

        $this->assertSame(1, ExamSession::count());
    }

    public function test_a_clash_through_http_is_a_flash_error_not_a_500(): void
    {
        $this->makeSession($this->maths);

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/schedule'), [
                'assessment_subject_id' => $this->science->id,
                'session_date'          => '2083-01-05',
                'starts_at'             => '11:00',
                'ends_at'               => '14:00',
            ])->assertSessionHas('error');

        $this->assertSame(1, ExamSession::count());
    }

    public function test_scheduling_is_frozen_once_results_are_verified(): void
    {
        $this->assessment->update(['status' => 'verified']);

        $response = $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/schedule'), [
                'assessment_subject_id' => $this->maths->id,
                'session_date'          => '2083-01-05',
                'starts_at'             => '10:00',
                'ends_at'               => '13:00',
            ]);

        $this->assertContains($response->status(), [403, 302]);
        $this->assertSame(0, ExamSession::count());
    }
}
