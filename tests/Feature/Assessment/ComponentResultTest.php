<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\ResultVersion;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\ReportService;
use App\Services\Assessment\ResultGovernanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * G4 — a marksheet can show theory and practical, and a reprint still can.
 *
 * A Nepali marksheet reads "Theory 45/75, Practical 20/25, Total 65/100". The
 * freeze kept only the subject total, so the breakdown was lost the moment
 * results were published — and re-deriving it from entries at print time would
 * contradict the rule this module is built on: a reprint never recomputes, it
 * reproduces what was issued.
 *
 * Note on the shape. The gap list asked for a `component_results` TABLE. The
 * marks already exist, per component, in assessment_entries; a second table
 * holding the same numbers is one more thing to keep in step, and the actual
 * need is that the FROZEN payload carries them. So the breakdown lives in the
 * result version, where reprints already look.
 */
class ComponentResultTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private User $student;
    private Assessment $assessment;
    private AssessmentSubject $subject;
    private AssessmentComponent $theory;
    private AssessmentComponent $practical;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        DB::table('subjects')->insert([
            'id' => 1, 'tenant_id' => $this->tenant->id, 'name' => 'Science',
            'theory_full_marks' => 75, 'theory_pass_marks' => 26,
            'practical_full_marks' => 25, 'practical_pass_marks' => 10,
            'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 1, 'full_marks' => 100, 'pass_marks' => 36,
        ]);
        $this->theory = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75, 'pass_marks' => 26, 'sort_order' => 1,
        ]);
        $this->practical = AssessmentComponent::create([
            'assessment_subject_id' => $this->subject->id, 'name' => 'Practical',
            'component_type' => 'practical', 'full_marks' => 25, 'pass_marks' => 10, 'sort_order' => 2,
        ]);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1,
        ]);

        app(EntryService::class)->record($this->theory, $this->student->id, 45.0, EntryStatus::Entered, $this->admin);
        app(EntryService::class)->record($this->practical, $this->student->id, 20.0, EntryStatus::Entered, $this->admin);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function publish(): void
    {
        $g = app(ResultGovernanceService::class);
        $g->calculate($this->assessment, $this->admin);
        $g->verify($this->assessment, $this->admin);
        $g->approve($this->assessment, $this->admin);
        $g->publish($this->assessment, $this->admin);
    }

    /** The component rows for our one student's one subject, from a report row. */
    private function componentsFrom(iterable $rows): array
    {
        foreach ($rows as $row) {
            if ((int) $row['student_id'] === (int) $this->student->id) {
                return $row['subjects'][0]['components'] ?? [];
            }
        }

        return [];
    }

    public function test_a_provisional_marksheet_shows_theory_and_practical(): void
    {
        $app = app(ResultGovernanceService::class);
        $app->calculate($this->assessment, $this->admin);

        $components = $this->componentsFrom(app(ReportService::class)->classMarksheet($this->assessment)['rows']);

        $this->assertCount(2, $components);
        $this->assertSame('Theory', $components[0]['name']);
        $this->assertEqualsWithDelta(45.0, $components[0]['obtained'], 0.01);
        $this->assertEqualsWithDelta(75.0, $components[0]['full_marks'], 0.01);
        $this->assertSame('Practical', $components[1]['name']);
        $this->assertEqualsWithDelta(20.0, $components[1]['obtained'], 0.01);
    }

    public function test_the_breakdown_survives_publication(): void
    {
        // The whole point: the freeze used to keep only the total, so a reprint
        // could never show the breakdown it was originally issued with.
        $this->publish();

        $version = ResultVersion::where('assessment_id', $this->assessment->id)->latest('version')->first();
        $payload = collect($version->payload);

        $components = $this->componentsFrom($payload);

        $this->assertCount(2, $components);
        $this->assertEqualsWithDelta(45.0, $components[0]['obtained'], 0.01);
        $this->assertEqualsWithDelta(20.0, $components[1]['obtained'], 0.01);
    }

    public function test_a_reprint_shows_the_same_breakdown_after_the_marks_change(): void
    {
        // A reprint reproduces what was issued. If it re-derived the breakdown
        // from entries it would quietly show today's marks under yesterday's
        // total, which is the worst of both.
        $this->publish();

        app(EntryService::class)->record(
            $this->theory, $this->student->id, 70.0, EntryStatus::Entered, $this->admin,
            ignoreLock: true
        );

        $components = $this->componentsFrom(app(ReportService::class)->classMarksheet($this->assessment)['rows']);

        $this->assertEqualsWithDelta(45.0, $components[0]['obtained'], 0.01,
            'A reprint showed the current mark rather than the one issued.');
    }

    public function test_components_keep_their_printed_order(): void
    {
        // Theory before practical, as a marksheet reads. Entry order is not
        // print order and must not decide it.
        $this->publish();

        $components = $this->componentsFrom(
            collect(ResultVersion::where('assessment_id', $this->assessment->id)->latest('version')->first()->payload)
        );

        $this->assertSame(['Theory', 'Practical'], array_column($components, 'name'));
    }

    public function test_an_absent_component_carries_no_number(): void
    {
        // A zero on a marksheet gets averaged by whoever reads it next. The
        // status travels so the sheet can print AB instead.
        app(EntryService::class)->record(
            $this->practical, $this->student->id, null, EntryStatus::Absent, $this->admin
        );

        $this->publish();

        $components = $this->componentsFrom(
            collect(ResultVersion::where('assessment_id', $this->assessment->id)->latest('version')->first()->payload)
        );

        $this->assertNull($components[1]['obtained']);
        $this->assertSame(EntryStatus::Absent->value, $components[1]['status']);
    }

    public function test_a_subject_with_no_components_reports_none(): void
    {
        // Not an empty theory row invented for symmetry — a subject that is not
        // split simply has no breakdown.
        $plain = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 1, 'full_marks' => 50, 'program_level_id' => null,
        ]);

        $detail = app(ResultGovernanceService::class)->componentDetailFor($this->assessment);

        $this->assertArrayNotHasKey($plain->id, $detail[$this->student->id] ?? []);
    }
}
