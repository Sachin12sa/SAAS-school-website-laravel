<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentType;
use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSource;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\GovernanceException;
use App\Services\Assessment\ReadinessService;
use App\Services\Assessment\ResultGovernanceService;
use App\Services\Assessment\SubjectSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * "Calculated 0 student result(s)" — the audit, pinned.
 *
 * A combined assessment on the live database reported success while producing
 * nothing, after a teacher had entered eleven marks into it. Three separate
 * faults lined up to make that possible, and one of them was mine.
 *
 *   1. Readiness checked that SOURCES EXIST but not that any of them had
 *      RESULTS. One source, no results in it, nothing to fold — and the module
 *      called that a successful calculation and moved to Calculated.
 *
 *   2. Phase F's auto-sync put subjects on a combined assessment, which reads
 *      no marks of its own. That gave it eleven papers it could never use.
 *
 *   3. The marks grid then happily accepted marks against those papers and
 *      discarded every one of them at calculation time, silently.
 *
 * Each of the three is harmless alone. Together they let a school enter a whole
 * term's marks into a screen that was never going to count them.
 */
class CombinedAssessmentAuditTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $student;
    private Assessment $source;
    private Assessment $combined;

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
        DB::table('class_subjects')->insert([
            'tenant_id' => $this->tenant->id, 'class_id' => 7, 'section_id' => null,
            'subject_id' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1,
        ]);

        // A first terminal that has NOT been calculated — the live situation.
        $this->source = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->source->id, 'class_id' => 7]);
        app(SubjectSyncService::class)->sync($this->source->fresh('scopes'));

        $this->combined = Assessment::create([
            'name' => 'Second Terminal', 'type' => AssessmentType::Combined->value,
        ]);
        AssessmentScope::create(['assessment_id' => $this->combined->id, 'class_id' => 7]);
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

    private function addSource(): void
    {
        AssessmentSource::create([
            'assessment_id'        => $this->combined->id,
            'source_assessment_id' => $this->source->id,
            'weight'               => 100,
        ]);
    }

    private function calculateSource(): void
    {
        $subject = AssessmentSubject::where('assessment_id', $this->source->id)->first();
        app(EntryService::class)->record($subject, $this->student->id, 80.0, EntryStatus::Entered, $this->admin);
        app(ResultGovernanceService::class)->calculate($this->source, $this->admin);
    }

    // ── 1. Sources existing is not the same as having anything to fold ───────

    public function test_a_source_with_no_results_blocks_the_calculation(): void
    {
        // The reported bug. One source configured, nothing calculated in it, and
        // the module reported "Calculated 0 student result(s)" over a green
        // banner and moved to Calculated.
        $this->addSource();

        $reason = app(ReadinessService::class)->blockingReason($this->combined);

        $this->assertNotNull($reason, 'An empty combined exam was allowed to calculate.');
        $this->assertStringContainsString('no results yet', $reason);
    }

    public function test_the_governance_layer_refuses_it_too(): void
    {
        // Not merely a warning on a checklist: the transition itself is refused,
        // or an empty result walks all the way to Published.
        $this->addSource();

        $this->expectException(GovernanceException::class);
        app(ResultGovernanceService::class)->calculate($this->combined, $this->admin);
    }

    public function test_once_the_source_is_calculated_it_goes_through(): void
    {
        $this->addSource();
        $this->calculateSource();

        $out = app(ResultGovernanceService::class)->calculate($this->combined->fresh(), $this->admin);

        $this->assertSame(1, $out['students']);
    }

    public function test_no_sources_at_all_is_still_blocked(): void
    {
        $this->assertNotNull(app(ReadinessService::class)->blockingReason($this->combined));
    }

    // ── 2. A combined assessment gets no subjects of its own ─────────────────

    public function test_auto_sync_does_not_give_it_subjects_it_cannot_use(): void
    {
        // My own Phase F change did this: subjects on a type that reads no
        // marks, which then invited a teacher to fill them in.
        $out = app(SubjectSyncService::class)->sync($this->combined->fresh('scopes'));

        $this->assertSame(0, $out['added']);
        $this->assertSame(0, AssessmentSubject::where('assessment_id', $this->combined->id)->count());
    }

    public function test_creating_one_through_the_form_leaves_it_without_subjects(): void
    {
        $this->actingAs($this->admin)
            ->post($this->url('admin/assessment'), [
                'name'       => 'Third Terminal',
                'type'       => AssessmentType::Combined->value,
                'class_ids'  => [7],
                'scope_mode' => 'k12',
            ])
            ->assertRedirect();

        $created = Assessment::where('name', 'Third Terminal')->firstOrFail();

        $this->assertSame(0, AssessmentSubject::where('assessment_id', $created->id)->count());
    }

    public function test_an_ordinary_exam_still_gets_its_subjects(): void
    {
        // The guard must not have quietly switched auto-sync off for everybody.
        $this->assertSame(1, AssessmentSubject::where('assessment_id', $this->source->id)->count());
    }

    // ── 3. The marks grid says so rather than swallowing marks ───────────────

    public function test_the_marks_grid_sends_you_to_the_sources_instead(): void
    {
        // Silently accepting marks that calculation will discard is how eleven
        // of them went missing without a word.
        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->combined->id.'/entry'))
            ->assertRedirect($this->url('admin/assessment/'.$this->combined->id.'/sources'))
            ->assertSessionHas('error');
    }

    public function test_the_message_says_where_the_marks_actually_go(): void
    {
        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->combined->id.'/entry'));

        $this->assertStringContainsString('exams it combines', session('error'));
    }

    public function test_an_ordinary_exam_still_opens_its_grid(): void
    {
        $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->source->id.'/entry'))
            ->assertOk();
    }
}
