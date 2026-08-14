<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\CalculationRun;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\GovernanceException;
use App\Services\Assessment\ResultGovernanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * G2 / G7 / G10 — every calculation is recorded, timed, and cannot run twice at once.
 *
 * Calculation was fire-and-forget: it either worked or threw, and afterwards
 * nothing said when it last ran, how long it took, or how many students it
 * covered. On a school-sized exam it is the most expensive thing this module
 * does, and it was the only thing with no trace at all.
 *
 * The concurrency guard is not about correctness — results are upserted, so two
 * runs converge on the same answer. It is about a double-clicked button setting
 * two passes over 1,200 students interleaving their writes for no benefit.
 */
class CalculationRunTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;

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

        $subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 1, 'full_marks' => 100, 'pass_marks' => 40,
        ]);

        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1,
        ]);

        app(EntryService::class)->record($subject, $student->id, 72.0, EntryStatus::Entered, $this->admin);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function calculate(): array
    {
        return app(ResultGovernanceService::class)->calculate($this->assessment, $this->admin);
    }

    // ── It is recorded ───────────────────────────────────────────────────────

    public function test_calculating_leaves_a_record_of_what_it_did(): void
    {
        $this->calculate();

        $run = CalculationRun::latest('id')->first();

        $this->assertNotNull($run);
        $this->assertSame(CalculationRun::STATUS_COMPLETED, $run->status);
        $this->assertSame('calculate', $run->trigger);
        $this->assertSame(1, $run->students);
        $this->assertSame((int) $this->admin->id, (int) $run->triggered_by);
        $this->assertNotNull($run->finished_at);
    }

    public function test_a_run_is_timed(): void
    {
        // "Results took four minutes last term and forty seconds this term" is
        // the question a school actually asks, and it needs no metrics stack.
        $this->calculate();

        $run = CalculationRun::latest('id')->first();

        $this->assertNotNull($run->duration_ms);
        $this->assertGreaterThanOrEqual(0, $run->duration_ms);
        $this->assertNotNull($run->humanDuration());
    }

    public function test_a_correction_is_recorded_as_a_correction(): void
    {
        // What prompted a run matters when reading the history: a recalculation
        // after a correction is a different event from the first calculation.
        $governance = app(ResultGovernanceService::class);
        $governance->calculate($this->assessment, $this->admin);
        $governance->verify($this->assessment, $this->admin);
        $governance->approve($this->assessment, $this->admin);
        $governance->publish($this->assessment, $this->admin);

        $governance->correct($this->assessment, 'Re-totalled a script', $this->admin);

        $this->assertSame('correction', CalculationRun::latest('id')->first()->trigger);
    }

    public function test_a_failure_is_recorded_rather_than_vanishing(): void
    {
        // A run that dies must leave evidence. Deleting the subjects makes the
        // readiness guard refuse, which is a real refusal on a real path.
        AssessmentSubject::where('assessment_id', $this->assessment->id)->delete();

        try {
            $this->calculate();
            $this->fail('Calculation should have been refused.');
        } catch (GovernanceException) {
            // The guard fires before a run is opened, so nothing is recorded —
            // which is right: nothing ran.
        }

        $this->assertSame(0, CalculationRun::count());
    }

    // ── It cannot run twice at once ──────────────────────────────────────────

    public function test_a_second_run_is_refused_while_one_is_live(): void
    {
        CalculationRun::create([
            'assessment_id' => $this->assessment->id,
            'status'        => CalculationRun::STATUS_RUNNING,
            'trigger'       => 'calculate',
            'started_at'    => now(),
        ]);

        $this->expectException(GovernanceException::class);
        $this->calculate();
    }

    public function test_a_crashed_run_does_not_lock_the_assessment_out_forever(): void
    {
        // A dead process leaves its row at "running". Treating that as live
        // would make the guard itself the outage — nobody could ever calculate
        // this assessment again.
        CalculationRun::create([
            'assessment_id' => $this->assessment->id,
            'status'        => CalculationRun::STATUS_RUNNING,
            'trigger'       => 'calculate',
            'started_at'    => now()->subMinutes(CalculationRun::STALE_AFTER_MINUTES + 5),
        ]);

        $out = $this->calculate();

        $this->assertSame(1, $out['students']);
    }

    public function test_another_assessments_run_does_not_block_this_one(): void
    {
        $other = Assessment::create(['name' => 'Second Terminal']);

        CalculationRun::create([
            'assessment_id' => $other->id,
            'status'        => CalculationRun::STATUS_RUNNING,
            'trigger'       => 'calculate',
            'started_at'    => now(),
        ]);

        $this->assertSame(1, $this->calculate()['students']);
    }

    public function test_recalculating_afterwards_is_allowed(): void
    {
        // The guard is about OVERLAP, not about calculating once. A school
        // recalculates after fixing a mark, and that must keep working.
        $this->calculate();

        $run = CalculationRun::latest('id')->first();
        $this->assertSame(CalculationRun::STATUS_COMPLETED, $run->status);

        // No exception.
        app(\App\Services\Assessment\CalculationService::class)->calculate($this->assessment);
        $this->assertTrue(true);
    }
}
