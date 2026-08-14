<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\RankingRule;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\ResultGovernanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Positions — Exam Master's "Generate Position", on V2 results.
 *
 * V2 has always ranked: RankingService runs inside every calculation, so
 * positions exist the moment results do. What was missing was somewhere to LOOK
 * at them. A school reads positions as a list, posts it and prints it, and none
 * of that was possible without opening the ledger and finding a rank column
 * among twenty others.
 *
 * The screen deliberately does not rank. Re-running calls the same service the
 * calculation does — a second implementation of "who came first" is how a
 * school ends up with two answers.
 */
class PositionsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;
    private AssessmentSubject $subject;

    /** @var array<int,User> */
    private array $students = [];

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
            'theory_full_marks' => 100, 'theory_pass_marks' => 40,
            'practical_full_marks' => 0, 'practical_pass_marks' => 0,
            'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $rule = RankingRule::create([
            'name' => 'Class rank', 'is_enabled' => true,
            'population' => 'class', 'metric' => 'percentage', 'tie_policy' => 'same_rank',
        ]);

        $this->assessment = Assessment::create([
            'name' => 'First Terminal', 'ranking_rule_id' => $rule->id,
        ]);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 1, 'full_marks' => 100, 'pass_marks' => 40,
        ]);

        // Three students, deliberately entered out of order so the screen
        // cannot pass by accident of insertion order.
        foreach ([[1, 55.0], [2, 91.0], [3, 73.0]] as [$roll, $marks]) {
            $student = $this->createTenantUser($this->tenant, [
                'user_type' => 3, 'class_id' => 7, 'roll_number' => $roll,
                'admission_number' => 'ADM-'.$roll,
            ]);
            $this->students[$roll] = $student;

            app(EntryService::class)->record($this->subject, $student->id, $marks, EntryStatus::Entered, $this->admin);
        }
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

    private function calculate(): void
    {
        app(ResultGovernanceService::class)->calculate($this->assessment, $this->admin);
    }

    // ── Reading the order ────────────────────────────────────────────────────

    public function test_positions_are_listed_best_first(): void
    {
        $this->calculate();

        $rows = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/positions?assessment='.$this->assessment->id))
            ->assertOk()
            ->viewData('rows');

        $this->assertSame([1, 2, 3], $rows->pluck('rank')->all());
        // Roll 2 scored 91 and comes first, whatever order they were entered in.
        $this->assertSame($this->students[2]->id, (int) $rows->first()->student_id);
    }

    public function test_an_unranked_student_stays_on_the_list(): void
    {
        // A child left out of the order is exactly who a teacher comes here to
        // find; dropping them makes the list quietly disagree with the register.
        $this->calculate();

        AssessmentResult::where('student_id', $this->students[3]->id)
            ->update(['rank' => null, 'rank_scope' => null]);

        $rows = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/positions?assessment='.$this->assessment->id))
            ->assertOk()
            ->viewData('rows');

        $this->assertCount(3, $rows);
        // ...and sorts last, rather than first on a null.
        $this->assertNull($rows->last()->rank);
    }

    public function test_the_list_can_be_narrowed_to_a_class(): void
    {
        $this->calculate();

        $rows = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/positions?assessment='.$this->assessment->id.'&class=7'))
            ->assertOk()
            ->viewData('rows');

        $this->assertCount(3, $rows);

        $none = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/positions?assessment='.$this->assessment->id.'&class=99'))
            ->assertOk()
            ->viewData('rows');

        $this->assertCount(0, $none);
    }

    // ── Re-running ───────────────────────────────────────────────────────────

    public function test_ranking_can_be_re_run_after_marks_change(): void
    {
        $this->calculate();

        // Roll 1 was last; a correction makes them first.
        app(EntryService::class)->record(
            $this->subject, $this->students[1]->id, 99.0, EntryStatus::Entered, $this->admin
        );
        app(\App\Services\Assessment\CalculationService::class)->calculate($this->assessment);

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/positions/regenerate'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $top = AssessmentResult::forAssessment($this->assessment->id)->where('rank', 1)->first();

        $this->assertSame($this->students[1]->id, (int) $top->student_id);
    }

    public function test_re_running_before_any_result_says_so(): void
    {
        // Two different reasons for an empty ranking, and the fix differs.
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/positions/regenerate'))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_ranking_switched_off_says_that_instead(): void
    {
        $this->calculate();
        RankingRule::find($this->assessment->ranking_rule_id)->update(['is_enabled' => false]);

        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment/'.$this->assessment->id.'/positions/regenerate'))
            ->assertRedirect()
            ->assertSessionHas('error');

        // And the stale ranks are cleared rather than left to contradict the
        // configuration that no longer justifies them.
        $this->assertSame(0, AssessmentResult::forAssessment($this->assessment->id)->whereNotNull('rank')->count());
    }

    // ── Printing it ──────────────────────────────────────────────────────────

    public function test_the_export_is_the_list_a_school_posts(): void
    {
        $this->calculate();

        $csv = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/positions/export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Position', $csv);
        $this->assertStringContainsString('ADM-2', $csv);
        // The order survives the export.
        $this->assertLessThan(strpos($csv, 'ADM-1'), strpos($csv, 'ADM-2'));
    }

    public function test_a_result_with_no_pass_rule_never_prints_as_fail(): void
    {
        // This list goes on a noticeboard. Null means the school configured no
        // pass concept, and printing FAIL for that would libel every student.
        $this->assessment->update(['pass_rule_id' => null]);
        $this->calculate();

        $csv = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/positions/export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringNotContainsString('FAIL', $csv);
    }

    public function test_the_screen_is_reachable_and_names_the_rule(): void
    {
        $this->calculate();

        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/positions?assessment='.$this->assessment->id))
            ->assertOk()
            ->assertSee('Positions')
            ->assertSee('ranked by');
    }
}
