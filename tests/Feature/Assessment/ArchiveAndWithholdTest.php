<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\CalculationService;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\ResultGovernanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * G6 and G8 — filing an exam away, and holding back one student's mark.
 *
 * Both are states the module could not express, and both are ordinary in a
 * Nepali school:
 *
 *   ARCHIVED  three years of finished terminals filling every work queue, with
 *             no way to put them aside that is not "cancelled" — which would
 *             claim they never counted.
 *   WITHHELD  one student's result held back for unpaid fees or a malpractice
 *             enquiry, while the rest of the class publishes normally. The only
 *             options were to publish it anyway or withhold the whole exam.
 */
class ArchiveAndWithholdTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $paid;
    private User $owing;
    private Assessment $assessment;
    private AssessmentSubject $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        DB::table('subjects')->insert([
            'id' => 1, 'tenant_id' => $this->tenant->id, 'name' => 'Science',
            'theory_full_marks' => 100, 'theory_pass_marks' => 40,
            'practical_full_marks' => 0, 'practical_pass_marks' => 0,
            'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 1, 'full_marks' => 100, 'pass_marks' => 40,
        ]);

        $this->paid  = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => 7, 'roll_number' => 1]);
        $this->owing = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => 7, 'roll_number' => 2]);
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

    private function publish(): void
    {
        $g = app(ResultGovernanceService::class);
        $g->calculate($this->assessment, $this->admin);
        $g->verify($this->assessment, $this->admin);
        $g->approve($this->assessment, $this->admin);
        $g->publish($this->assessment, $this->admin);
    }

    // ── G8: one student's mark held back ─────────────────────────────────────

    public function test_a_withheld_mark_is_not_counted_as_zero(): void
    {
        // Counting a held-back mark as nothing would fail a student over an
        // unpaid fee — which is the whole reason this state has to exist
        // separately from "absent".
        app(EntryService::class)->record($this->subject, $this->owing->id, 88.0, EntryStatus::Entered, $this->admin);
        app(EntryService::class)->record($this->subject, $this->owing->id, null, EntryStatus::Withheld, $this->admin);

        app(CalculationService::class)->calculate($this->assessment);

        $result = \App\Models\Assessment\AssessmentResult::where('student_id', $this->owing->id)->first();

        $this->assertEqualsWithDelta(0.0, $result->total_obtained, 0.01);
        // Nothing counted toward the total, so there is no percentage to give —
        // not a zero percent.
        $this->assertNull($result->percentage);
    }

    public function test_withholding_one_student_leaves_the_rest_of_the_class_alone(): void
    {
        app(EntryService::class)->record($this->subject, $this->paid->id, 70.0, EntryStatus::Entered, $this->admin);
        app(EntryService::class)->record($this->subject, $this->owing->id, null, EntryStatus::Withheld, $this->admin);

        app(CalculationService::class)->calculate($this->assessment);

        $ok = \App\Models\Assessment\AssessmentResult::where('student_id', $this->paid->id)->first();

        $this->assertEqualsWithDelta(70.0, $ok->percentage, 0.01);
        $this->assertSame(AssessmentStatus::Draft, $this->assessment->fresh()->status);
    }

    public function test_a_withheld_entry_counts_as_entered_for_progress(): void
    {
        // The mark exists and was typed; only its release is held. A progress
        // bar saying the class is unfinished because one result is under
        // enquiry is telling a lie.
        $this->assertTrue(EntryStatus::Withheld->isComplete());
        $this->assertFalse(EntryStatus::Withheld->contributesToTotal());
    }

    public function test_withheld_says_so_rather_than_looking_like_an_absence(): void
    {
        // A dash tells a family nothing; an absence mark tells them something
        // untrue. "WITHHELD" tells them to come and speak to the school.
        $this->assertTrue(EntryStatus::Withheld->isWithheld());
        $this->assertFalse(EntryStatus::Absent->isWithheld());
        $this->assertSame('Withheld', EntryStatus::Withheld->label());
    }

    // ── G6: filing a finished exam away ──────────────────────────────────────

    public function test_an_archived_exam_leaves_the_working_queues(): void
    {
        app(EntryService::class)->record($this->subject, $this->paid->id, 70.0, EntryStatus::Entered, $this->admin);
        $this->publish();

        app(ResultGovernanceService::class)->archive($this->assessment, $this->admin);

        $this->assertSame(AssessmentStatus::Archived, $this->assessment->fresh()->status);
        $this->assertSame(0, Assessment::current()->count());
        // Still there — filed away, not deleted.
        $this->assertSame(1, Assessment::active()->count());
    }

    public function test_a_family_keeps_a_marksheet_after_the_office_tidies_up(): void
    {
        // Taking last year's marksheet away from a student because the office
        // archived the exam would be indefensible.
        app(EntryService::class)->record($this->subject, $this->paid->id, 70.0, EntryStatus::Entered, $this->admin);
        $this->publish();
        app(ResultGovernanceService::class)->archive($this->assessment, $this->admin);

        $this->assertTrue($this->assessment->fresh()->status->isVisibleToFamilies());
    }

    public function test_archiving_is_reversible(): void
    {
        app(EntryService::class)->record($this->subject, $this->paid->id, 70.0, EntryStatus::Entered, $this->admin);
        $this->publish();

        $g = app(ResultGovernanceService::class);
        $g->archive($this->assessment, $this->admin);
        $g->restore($this->assessment->fresh(), $this->admin);

        $this->assertSame(AssessmentStatus::Published, $this->assessment->fresh()->status);
        $this->assertSame(1, Assessment::current()->count());
    }

    public function test_an_unfinished_exam_cannot_be_archived(): void
    {
        // Filing away something still being entered would hide live work.
        $this->expectException(\App\Services\Assessment\GovernanceException::class);

        app(ResultGovernanceService::class)->archive($this->assessment, $this->admin);
    }

    public function test_archiving_is_not_cancelling(): void
    {
        // A cancelled exam did not count; an archived one counted and is over.
        // Conflating them would erase legitimate results from a school's history.
        $this->assertNotSame(AssessmentStatus::Cancelled, AssessmentStatus::Archived);
        $this->assertTrue(AssessmentStatus::Archived->isVisibleToFamilies());
        $this->assertFalse(AssessmentStatus::Cancelled->isVisibleToFamilies());
    }

    public function test_the_archive_action_is_reachable(): void
    {
        app(EntryService::class)->record($this->subject, $this->paid->id, 70.0, EntryStatus::Entered, $this->admin);
        $this->publish();

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/archive'))
            ->assertRedirect();

        $this->assertSame(AssessmentStatus::Archived, $this->assessment->fresh()->status);
    }

    // ── The derived entry phase ──────────────────────────────────────────────

    public function test_the_entry_phase_is_derived_rather_than_stored(): void
    {
        // "Ready", "entry open" and "locked" are all facts about data that
        // already exists. Storing a second copy of a derivable fact is how the
        // copy and the truth drift apart.
        $this->assertSame('Being set up', AssessmentStatus::Draft->entryPhase(false, false));
        $this->assertSame('Open for entry', AssessmentStatus::Draft->entryPhase(true, false));
        $this->assertSame('Locked', AssessmentStatus::Draft->entryPhase(true, true));
        $this->assertSame('Locked', AssessmentStatus::Published->entryPhase(true, false));
    }
}
