<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\ResultCorrection;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\CorrectionRequestService;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * G3 — a mark can be questioned after entry has closed.
 *
 * Correcting a result was immediate and admin-only. The person who NOTICES a
 * wrong mark is nearly always the subject teacher, and once entry was locked
 * they had no route at all: the mark could only be changed by finding an
 * administrator and telling them, which leaves no record of who spotted it,
 * what it was before, or why anybody agreed.
 *
 * Three things are pinned here:
 *
 *   1. asking changes nothing — that is what makes it safe to let a teacher ask
 *   2. approving applies the mark AND re-freezes a published result, so the
 *      marksheet and the register cannot end up disagreeing
 *   3. the entry guards still hold. The lock is bypassed because being past it
 *      is the whole point; the maximum-marks rule and absent-is-not-zero are not.
 */
class CorrectionRequestTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $student;
    private Assessment $assessment;
    private AssessmentSubject $subject;
    private AssessmentComponent $theory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        DB::table('subjects')->insert([
            'id' => 1, 'tenant_id' => $this->tenant->id, 'name' => 'Science',
            'theory_full_marks' => 75, 'theory_pass_marks' => 26,
            'practical_full_marks' => 0, 'practical_pass_marks' => 0,
            'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // A real row: class_subject_timetables carries a foreign key to it,
        // and the teacher-assignment fixture below needs one that exists.
        DB::table('classes')->insert([
            'id' => 7, 'tenant_id' => $this->tenant->id, 'name' => 'Class 7',
            'status' => 0, 'is_delete' => 0, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 1, 'full_marks' => 75, 'pass_marks' => 26,
        ]);
        $this->theory = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75, 'pass_marks' => 26,
        ]);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1, 'admission_number' => 'ADM-1',
        ]);

        // A mark, entered and then closed over.
        app(EntryService::class)->record($this->theory, $this->student->id, 62.0, EntryStatus::Entered, $this->admin);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function lockEntry(): void
    {
        $this->assessment->update(['entry_locked_at' => now()]);
    }

    private function ask(float $marks = 68.0, string $reason = 'Addition error on page 3'): ResultCorrection
    {
        return app(CorrectionRequestService::class)->request(
            $this->subject, $this->student->id, $marks, EntryStatus::Entered,
            $reason, $this->theory, $this->admin,
        );
    }

    private function entry(): ?AssessmentEntry
    {
        return AssessmentEntry::where('assessment_component_id', $this->theory->id)
            ->where('student_id', $this->student->id)
            ->first();
    }

    private function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    // ── Asking changes nothing ───────────────────────────────────────────────

    public function test_a_request_records_the_change_without_making_it(): void
    {
        $this->lockEntry();

        $correction = $this->ask();

        $this->assertSame(ResultCorrection::STATUS_PENDING, $correction->status);
        // The mark is untouched — which is exactly what makes it safe to let a
        // teacher raise one.
        $this->assertEqualsWithDelta(62.0, $this->entry()->obtained, 0.01);
    }

    public function test_a_request_remembers_what_the_asker_was_looking_at(): void
    {
        // Copied at request time, not read at review time: a reviewer a week
        // later needs to see what prompted this, and the two differing is
        // itself information.
        $correction = $this->ask();

        $this->assertEqualsWithDelta(62.0, $correction->current_marks, 0.01);
        $this->assertSame(EntryStatus::Entered, $correction->current_status);
        $this->assertEqualsWithDelta(68.0, $correction->requested_marks, 0.01);
    }

    public function test_a_request_without_a_reason_is_refused(): void
    {
        $this->expectException(\App\Services\Assessment\CorrectionException::class);

        app(CorrectionRequestService::class)->request(
            $this->subject, $this->student->id, 68.0, EntryStatus::Entered, '   ', $this->theory, $this->admin
        );
    }

    public function test_the_same_mark_cannot_be_queued_twice(): void
    {
        // Two pending requests for one cell means the second reviewer decides
        // against a value the first already changed.
        $this->ask();

        $this->expectException(\App\Services\Assessment\CorrectionException::class);
        $this->ask(70.0);
    }

    // ── Approving applies, and keeps the result honest ───────────────────────

    public function test_approving_applies_the_mark(): void
    {
        $this->lockEntry();
        $correction = $this->ask();

        app(CorrectionRequestService::class)->approve($correction, $this->admin);

        $this->assertEqualsWithDelta(68.0, $this->entry()->obtained, 0.01);
        $this->assertSame(ResultCorrection::STATUS_APPROVED, $correction->fresh()->status);
        $this->assertNotNull($correction->fresh()->applied_at);
    }

    public function test_approving_works_even_though_entry_is_locked(): void
    {
        // Being past the lock is the entire reason a correction exists, so
        // refusing here would make the feature unable to do its job.
        $this->lockEntry();

        app(CorrectionRequestService::class)->approve($this->ask(), $this->admin);

        $this->assertEqualsWithDelta(68.0, $this->entry()->obtained, 0.01);
    }

    public function test_approving_a_published_result_re_freezes_it(): void
    {
        // A published result whose underlying mark quietly changed is worse
        // than either figure, because the marksheet and the register now
        // disagree and nobody can tell which is right.
        app(\App\Services\Assessment\ResultGovernanceService::class)->calculate($this->assessment, $this->admin);
        app(\App\Services\Assessment\ResultGovernanceService::class)->verify($this->assessment, $this->admin);
        app(\App\Services\Assessment\ResultGovernanceService::class)->approve($this->assessment, $this->admin);
        app(\App\Services\Assessment\ResultGovernanceService::class)->publish($this->assessment, $this->admin);

        $before = \App\Models\Assessment\ResultVersion::where('assessment_id', $this->assessment->id)->max('version');

        app(CorrectionRequestService::class)->approve($this->ask(), $this->admin);

        $after = \App\Models\Assessment\ResultVersion::where('assessment_id', $this->assessment->id)->max('version');

        $this->assertGreaterThan($before, $after, 'A published result was not re-frozen after a correction.');

        // And the stored result reflects the corrected mark.
        $result = \App\Models\Assessment\AssessmentResult::where('assessment_id', $this->assessment->id)
            ->where('student_id', $this->student->id)->first();
        $this->assertEqualsWithDelta(68.0, $result->total_obtained, 0.01);
    }

    public function test_a_draft_assessment_is_not_re_frozen_for_nothing(): void
    {
        // Nothing is out yet, so there is nothing to bring back into step.
        app(CorrectionRequestService::class)->approve($this->ask(), $this->admin);

        $this->assertSame(AssessmentStatus::Draft, $this->assessment->fresh()->status);
        $this->assertSame(0, \App\Models\Assessment\ResultVersion::where('assessment_id', $this->assessment->id)->count());
    }

    // ── The entry guards still hold ──────────────────────────────────────────

    public function test_a_correction_cannot_smuggle_a_mark_above_the_maximum(): void
    {
        // A correction is a normal write with a recorded decision in front of
        // it, not a way around the rules.
        $this->lockEntry();

        $correction = app(CorrectionRequestService::class)->request(
            $this->subject, $this->student->id, 900.0, EntryStatus::Entered,
            'Should be nine hundred', $this->theory, $this->admin,
        );

        $this->expectException(\App\Services\Assessment\EntryException::class);
        app(CorrectionRequestService::class)->approve($correction, $this->admin);
    }

    public function test_correcting_to_absent_clears_the_mark_rather_than_zeroing_it(): void
    {
        $this->lockEntry();

        $correction = app(CorrectionRequestService::class)->request(
            $this->subject, $this->student->id, null, EntryStatus::Absent,
            'Student did not sit this paper', $this->theory, $this->admin,
        );

        app(CorrectionRequestService::class)->approve($correction, $this->admin);

        $entry = $this->entry();
        $this->assertSame(EntryStatus::Absent, $entry->status);
        $this->assertNull($entry->obtained, 'An absence was recorded as a score.');
    }

    // ── Rejecting ────────────────────────────────────────────────────────────

    public function test_rejecting_leaves_the_mark_alone_and_records_why(): void
    {
        $correction = $this->ask();

        app(CorrectionRequestService::class)->reject($correction, $this->admin, 'The original script says 62.');

        $this->assertSame(ResultCorrection::STATUS_REJECTED, $correction->fresh()->status);
        $this->assertEqualsWithDelta(62.0, $this->entry()->obtained, 0.01);
        $this->assertStringContainsString('62', $correction->fresh()->review_note);
    }

    public function test_a_rejection_must_say_why(): void
    {
        // A refusal without a reason tells the teacher nothing, and they will
        // simply raise it again.
        $this->expectException(\App\Services\Assessment\CorrectionException::class);

        app(CorrectionRequestService::class)->reject($this->ask(), $this->admin, '');
    }

    public function test_a_reviewed_request_cannot_be_reviewed_again(): void
    {
        $correction = $this->ask();
        app(CorrectionRequestService::class)->approve($correction, $this->admin);

        $this->expectException(\App\Services\Assessment\CorrectionException::class);
        app(CorrectionRequestService::class)->approve($correction->fresh(), $this->admin);
    }

    // ── Through the screens ──────────────────────────────────────────────────

    public function test_a_teacher_can_raise_one_for_their_own_subject(): void
    {
        $teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams'],
        ]);

        // A subject teacher is one who teaches it on the TIMETABLE — the same
        // source TeacherScopeService reads. assign_class_teachers is class and
        // section level only and says nothing about which subject.
        $weekId = DB::table('weeks')->where('name', 'Sunday')->value('id')
            ?? DB::table('weeks')->insertGetId(['name' => 'Sunday', 'created_at' => now(), 'updated_at' => now()]);

        DB::table('class_subject_timetables')->insert([
            'tenant_id' => $this->tenant->id, 'class_id' => 7, 'section_id' => null,
            'subject_id' => 1, 'teacher_id' => $teacher->id, 'is_break' => 0,
            'week_id' => $weekId, 'start_time' => '10:00:00', 'end_time' => '10:45:00', 'is_delete' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($teacher)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/corrections'), [
                'assessment_subject_id'   => $this->subject->id,
                'assessment_component_id' => $this->theory->id,
                'student_id'              => $this->student->id,
                'requested_status'        => 'entered',
                'requested_marks'         => 68,
                'reason'                  => 'Addition error on page 3',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, ResultCorrection::count());
    }

    public function test_a_teacher_cannot_raise_one_for_someone_elses_subject(): void
    {
        // A request is cheap to make and costly to review; it must still be
        // about a paper that is theirs.
        $stranger = $this->createTenantUser($this->tenant, ['user_type' => 2]);

        $this->actingAs($stranger)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/corrections'), [
                'assessment_subject_id' => $this->subject->id,
                'student_id'            => $this->student->id,
                'requested_status'      => 'entered',
                'requested_marks'       => 68,
                'reason'                => 'I think it is wrong',
            ])
            ->assertForbidden();

        $this->assertSame(0, ResultCorrection::count());
    }

    public function test_a_teacher_cannot_approve_their_own_request(): void
    {
        // Asking is wide; deciding is not. Approving applies the mark and
        // re-issues a published result, so it takes the authority that
        // publishes one.
        $teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);
        $correction = $this->ask();

        $this->actingAs($teacher)
            ->post($this->url('admin/assessment/corrections/'.$correction->id.'/approve'))
            ->assertForbidden();

        $this->assertSame(ResultCorrection::STATUS_PENDING, $correction->fresh()->status);
    }

    public function test_the_queue_puts_waiting_requests_first(): void
    {
        $done = $this->ask();
        app(CorrectionRequestService::class)->reject($done, $this->admin, 'Original script says 62.');

        // A second, still waiting.
        app(CorrectionRequestService::class)->request(
            $this->subject, $this->student->id, 70.0, EntryStatus::Entered,
            'Re-totalled the script', $this->theory, $this->admin,
        );

        $rows = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/corrections'))
            ->assertOk()
            ->viewData('corrections');

        // It is a worklist, not an archive.
        $this->assertSame(ResultCorrection::STATUS_PENDING, $rows->first()->status);
    }

    public function test_the_locked_grid_offers_the_request_where_the_error_is_noticed(): void
    {
        $this->lockEntry();

        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/entry?subject='.$this->subject->id))
            ->assertOk()
            ->assertSee('Request a correction');
    }

    public function test_an_open_grid_does_not_offer_it(): void
    {
        // Entry is open — just fix the mark.
        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/entry?subject='.$this->subject->id))
            ->assertOk()
            ->assertDontSee('Request a correction');
    }
}
