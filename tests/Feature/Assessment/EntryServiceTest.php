<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryException;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Mark entry invariants.
 *
 * The headline behaviour is the four-state model: a 0 is a real score, a blank
 * is "not entered", absent is neither, and none of them are interchangeable.
 * V1 could not tell them apart, which is why an absent student ranked last.
 */
class EntryServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private EntryService $svc;
    private Assessment $assessment;
    private AssessmentSubject $subject;
    private AssessmentComponent $theory;
    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->svc     = new EntryService();
        $this->teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        $this->subject    = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 1,
            'full_marks' => 100, 'pass_marks' => 35,
        ]);
        $this->theory = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75, 'pass_marks' => 27,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── The four states ─────────────────────────────────────────────────────

    public function test_zero_is_a_real_score_and_is_stored(): void
    {
        $entry = $this->svc->record($this->theory, 101, 0.0, EntryStatus::Entered, $this->teacher);

        $this->assertSame(EntryStatus::Entered, $entry->status);
        $this->assertEquals(0.0, (float) $entry->obtained);
        $this->assertSame(0.0, $entry->contributedValue(), 'a zero counts toward the total');
    }

    public function test_absent_is_not_stored_as_zero(): void
    {
        $entry = $this->svc->markAbsent($this->theory, 102, $this->teacher);

        $this->assertSame(EntryStatus::Absent, $entry->status);
        $this->assertNull($entry->obtained, 'absent must never be recorded as 0');
        $this->assertNull($entry->contributedValue(), 'absent contributes nothing to the total');
        $this->assertTrue($entry->status->isAbsentLike());
    }

    public function test_a_blank_cell_is_not_entered_rather_than_zero(): void
    {
        $result = $this->svc->saveMany($this->theory, [
            ['student_id' => 103, 'obtained' => null],
        ], $this->teacher);

        $this->assertSame(1, $result['saved']);

        $entry = AssessmentEntry::forStudent(103)->first();
        $this->assertSame(EntryStatus::NotEntered, $entry->status);
        $this->assertNull($entry->obtained);
        $this->assertFalse($entry->status->isComplete(), 'it still needs filling in');
    }

    public function test_exempt_and_na_carry_no_value(): void
    {
        $exempt = $this->svc->record($this->theory, 104, null, EntryStatus::Exempt, $this->teacher);
        $na     = $this->svc->record($this->theory, 105, null, EntryStatus::NotApplicable, $this->teacher);

        $this->assertNull($exempt->obtained);
        $this->assertNull($na->obtained);
        $this->assertTrue($exempt->status->isComplete(), 'exempt is a decision, not an omission');
    }

    public function test_a_value_supplied_with_a_non_entered_status_is_discarded(): void
    {
        // Defence in depth: even a direct model write cannot make absent mean 0.
        $entry = AssessmentEntry::create([
            'assessment_id'         => $this->assessment->id,
            'assessment_subject_id' => $this->subject->id,
            'student_id'            => 106,
            'obtained'              => 42,
            'status'                => EntryStatus::Absent->value,
        ]);

        $this->assertNull($entry->fresh()->obtained);
    }

    // ── Maximum marks + authorised override ─────────────────────────────────

    public function test_a_mark_above_the_maximum_is_refused(): void
    {
        $this->expectException(EntryException::class);
        $this->expectExceptionMessage('exceeds the maximum');

        $this->svc->record($this->theory, 107, 80.0, EntryStatus::Entered, $this->teacher);
    }

    public function test_an_override_with_a_reason_is_accepted_and_recorded(): void
    {
        $entry = $this->svc->record(
            $this->theory, 108, 80.0, EntryStatus::Entered, $this->teacher,
            overrideReason: 'Board grace marks awarded',
        );

        $this->assertEquals(80.0, (float) $entry->obtained);
        $this->assertTrue($entry->wasOverridden(), 'the override becomes part of the record');
        $this->assertSame($this->teacher->id, $entry->override_by);
        $this->assertSame('Board grace marks awarded', $entry->override_reason);
    }

    public function test_a_blank_override_reason_does_not_count_as_authorisation(): void
    {
        $this->expectException(EntryException::class);

        $this->svc->record(
            $this->theory, 109, 80.0, EntryStatus::Entered, $this->teacher,
            overrideReason: '   ',
        );
    }

    public function test_negative_marks_are_refused(): void
    {
        $this->expectException(EntryException::class);
        $this->expectExceptionMessage('cannot be negative');

        $this->svc->record($this->theory, 110, -1.0, EntryStatus::Entered, $this->teacher);
    }

    public function test_the_maximum_for_a_subject_without_components_is_its_own_full_marks(): void
    {
        $plain = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 9, 'full_marks' => 50,
        ]);

        $this->expectException(EntryException::class);
        $this->svc->record($plain, 111, 51.0, EntryStatus::Entered, $this->teacher);
    }

    // ── Locking ─────────────────────────────────────────────────────────────

    public function test_entry_is_refused_once_results_are_verified(): void
    {
        $this->svc->record($this->theory, 112, 40.0, EntryStatus::Entered, $this->teacher);

        $this->assessment->update(['status' => AssessmentStatus::Verified->value]);
        $this->subject->refresh()->load('assessment');

        $this->expectException(EntryException::class);
        $this->expectExceptionMessage('can no longer be entered');

        $this->svc->record($this->theory->fresh(), 112, 45.0, EntryStatus::Entered, $this->teacher);
    }

    public function test_a_locked_row_cannot_be_changed(): void
    {
        $entry = $this->svc->record($this->theory, 113, 40.0, EntryStatus::Entered, $this->teacher);
        $entry->update(['is_locked' => true]);

        $this->expectException(EntryException::class);
        $this->expectExceptionMessage('locked');

        $this->svc->record($this->theory, 113, 45.0, EntryStatus::Entered, $this->teacher);
    }

    // ── Idempotency & bulk ──────────────────────────────────────────────────

    public function test_recording_twice_updates_rather_than_duplicates(): void
    {
        $this->svc->record($this->theory, 114, 40.0, EntryStatus::Entered, $this->teacher);
        $this->svc->record($this->theory, 114, 55.0, EntryStatus::Entered, $this->teacher);

        $this->assertSame(1, AssessmentEntry::forStudent(114)->count(), 'saves must be idempotent');
        $this->assertEquals(55.0, (float) AssessmentEntry::forStudent(114)->first()->obtained);
    }

    public function test_bulk_save_reports_per_student_errors_without_losing_good_rows(): void
    {
        $result = $this->svc->saveMany($this->theory, [
            ['student_id' => 201, 'obtained' => 60],
            ['student_id' => 202, 'obtained' => 999],          // over the maximum
            ['student_id' => 203, 'obtained' => 0],
            ['student_id' => 204, 'status'   => 'absent'],
        ], $this->teacher);

        $this->assertSame(3, $result['saved'], 'the valid rows still save');
        $this->assertArrayHasKey(202, $result['errors']);
        $this->assertStringContainsString('exceeds the maximum', $result['errors'][202]);

        $this->assertEquals(0.0, (float) AssessmentEntry::forStudent(203)->first()->obtained);
        $this->assertSame(EntryStatus::Absent, AssessmentEntry::forStudent(204)->first()->status);
    }

    // ── Progress ────────────────────────────────────────────────────────────

    public function test_progress_counts_only_rows_still_needing_entry(): void
    {
        $this->svc->saveMany($this->theory, [
            ['student_id' => 301, 'obtained' => 50],
            ['student_id' => 302, 'obtained' => null],   // not entered
            ['student_id' => 303, 'status'   => 'absent'],
            ['student_id' => 304, 'obtained' => 0],      // a real zero counts as done
        ], $this->teacher);

        $progress = $this->svc->progress($this->assessment);

        $this->assertSame(4, $progress['expected']);
        $this->assertSame(1, $progress['pending'], 'only the blank cell is outstanding');
        $this->assertSame(3, $progress['complete']);
        $this->assertSame(75.0, $progress['percent']);
    }

    // ── Tenancy ─────────────────────────────────────────────────────────────

    public function test_entries_are_scoped_to_their_tenant(): void
    {
        $this->svc->record($this->theory, 401, 50.0, EntryStatus::Entered, $this->teacher);
        $this->assertSame(1, AssessmentEntry::count());

        $other = $this->createTenant('beta');
        tenancy()->end();
        tenancy()->initialize($other);

        $this->assertSame(0, AssessmentEntry::count());
    }
}
