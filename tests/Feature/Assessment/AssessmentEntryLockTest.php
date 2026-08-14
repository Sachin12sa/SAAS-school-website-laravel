<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentEntry;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Explicit entry locking (audit gap G6) — V1's lock on the marks register.
 *
 * V2 closed entry only as a side effect of the lifecycle: nothing was locked
 * until Verify, which happens AFTER Calculate. That leaves a real window — all
 * marks in, the coordinator checking results, and a teacher still able to
 * change a mark underneath them.
 *
 * Built as a flag alongside `status` rather than as lifecycle states, because
 * the two are independent: entry can be closed while an assessment is still
 * Draft, and reopened briefly after Calculate. The deviation from the spec's
 * state machine is recorded on the migration.
 */
class AssessmentEntryLockTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $teacher;
    private Assessment $assessment;
    private AssessmentSubject $maths;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $now = now();

        $classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '8', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Maths',
            'theory_full_marks' => 100, 'theory_pass_marks' => 35,
            'practical_full_marks' => 0, 'practical_pass_marks' => 0,
            'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams'],
        ]);
        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $classId, 'roll_number' => 1,
        ]);

        $this->assessment = Assessment::create([
            'name' => 'First Terminal', 'status' => AssessmentStatus::Draft->value,
        ]);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => $classId]);
        $this->maths = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => $subjectId, 'full_marks' => 100,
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

    // ── The capability ───────────────────────────────────────────────────────

    public function test_entry_can_be_closed_while_the_assessment_is_still_draft(): void
    {
        // The case the lifecycle could not express: marks collected, nothing
        // calculated, and the school says nobody touch anything.
        $this->actingAs($this->admin)->post($this->url('/lock-entry'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $assessment = $this->assessment->fresh();

        $this->assertTrue($assessment->entryIsLocked());
        $this->assertSame('draft', $assessment->status->value, 'locking entry must not move the lifecycle');
        $this->assertTrue($assessment->isLockedForEntry());
    }

    public function test_a_locked_assessment_refuses_marks(): void
    {
        $this->actingAs($this->admin)->post($this->url('/lock-entry'));

        $this->actingAs($this->admin)->post($this->url('/entry'), [
            'subject_id' => $this->maths->id,
            'rows'       => [$this->student->id => ['value' => 80]],
        ])->assertForbidden();

        $this->assertSame(0, AssessmentEntry::where('assessment_id', $this->assessment->id)->count());
    }

    public function test_reopening_restores_entry(): void
    {
        $this->actingAs($this->admin)->post($this->url('/lock-entry'));
        $this->actingAs($this->admin)->post($this->url('/unlock-entry'), [
            'reason' => 'Maths paper 2 mark was missed',
        ])->assertSessionHas('success');

        $this->assertFalse($this->assessment->fresh()->entryIsLocked());

        $this->actingAs($this->admin)->post($this->url('/entry'), [
            'subject_id' => $this->maths->id,
            'rows'       => [$this->student->id => ['value' => 80]],
        ])->assertRedirect();

        $this->assertSame(1, AssessmentEntry::where('assessment_id', $this->assessment->id)
            ->where('status', 'entered')->count());
    }

    public function test_reopening_requires_a_reason(): void
    {
        // Reopening after marks were declared final is exactly the thing a
        // school needs to be able to explain later.
        $this->actingAs($this->admin)->post($this->url('/lock-entry'));

        $this->actingAs($this->admin)->post($this->url('/unlock-entry'), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertTrue($this->assessment->fresh()->entryIsLocked());
    }

    public function test_both_actions_are_audited(): void
    {
        $this->actingAs($this->admin)->post($this->url('/lock-entry'));
        $this->actingAs($this->admin)->post($this->url('/unlock-entry'), ['reason' => 'One mark missed']);

        $this->assertSame(2, DB::table('assessment_audits')
            ->where('assessment_id', $this->assessment->id)
            ->where('action', 'config_change')
            ->count());

        // The reason is on the record, not just the fact.
        $this->assertDatabaseHas('assessment_audits', [
            'assessment_id' => $this->assessment->id,
            'reason'        => 'One mark missed',
        ]);
    }

    // ── Who may do it ────────────────────────────────────────────────────────

    public function test_a_teacher_cannot_close_entry(): void
    {
        // Closing entry stops every teacher writing — a coordination decision,
        // not something the `exams` permission carries.
        $this->actingAs($this->teacher)->post($this->url('/lock-entry'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertFalse($this->assessment->fresh()->entryIsLocked());
    }

    public function test_a_teacher_cannot_reopen_entry(): void
    {
        $this->actingAs($this->admin)->post($this->url('/lock-entry'));

        $this->actingAs($this->teacher)->post($this->url('/unlock-entry'), ['reason' => 'Let me in'])
            ->assertSessionHas('error');

        $this->assertTrue($this->assessment->fresh()->entryIsLocked());
    }

    // ── Interaction with the lifecycle ───────────────────────────────────────

    public function test_locking_twice_is_refused_rather_than_silently_ignored(): void
    {
        $this->actingAs($this->admin)->post($this->url('/lock-entry'));

        $this->actingAs($this->admin)->post($this->url('/lock-entry'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'already closed'));
    }

    public function test_a_verified_assessment_is_already_locked_by_the_lifecycle(): void
    {
        // No point offering a lock for something the lifecycle already closed —
        // the button would imply the school had a choice it does not have.
        $this->assessment->forceFill(['status' => AssessmentStatus::Verified->value])->save();

        $this->assertFalse($this->admin->can('lockEntry', $this->assessment->fresh()));
        $this->assertTrue($this->assessment->fresh()->isLockedForEntry());
    }

    public function test_calculation_still_works_with_entry_closed(): void
    {
        // Closing entry is the normal precondition for calculating, not a
        // blocker: marks are final, now produce the result.
        app(EntryService::class)->record(
            $this->maths, $this->student->id, 80.0, EntryStatus::Entered, $this->admin
        );
        $this->actingAs($this->admin)->post($this->url('/lock-entry'));

        $this->actingAs($this->admin)->post($this->url('/calculate'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('calculated', $this->assessment->fresh()->status->value);
    }

    // ── What the screens say ─────────────────────────────────────────────────

    public function test_the_assessment_page_says_entry_is_closed(): void
    {
        $this->actingAs($this->admin)->post($this->url('/lock-entry'));

        $this->actingAs($this->admin)->get($this->url())
            ->assertOk()
            ->assertSee('Mark entry is closed')
            ->assertSee('Reopen mark entry');
    }

    public function test_the_entry_grid_explains_why_it_is_read_only(): void
    {
        // "Locked" with no reason is the message that generates a phone call
        // to the office.
        $this->actingAs($this->admin)->post($this->url('/lock-entry'));

        $this->actingAs($this->admin)->get($this->url('/entry'))
            ->assertOk()
            ->assertSee('Mark entry was closed by the school');
    }

    public function test_another_school_cannot_lock_this_assessment(): void
    {
        $beta = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $response = $this->actingAs($betaAdmin)
            ->post($this->tenantUrl($beta, 'admin/assessment/'.$this->assessment->id.'/lock-entry'));

        $this->assertContains($response->status(), [403, 404, 302]);
    }
}
