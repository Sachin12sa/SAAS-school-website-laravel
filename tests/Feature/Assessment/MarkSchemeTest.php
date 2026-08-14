<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\EntryService;
use App\Services\Assessment\MarkSchemeException;
use App\Services\Assessment\MarkSchemeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Different exams are marked differently, and the school already wrote down how.
 *
 * The routine screen offered exactly two boxes — theory and practical — so an
 * exam marked out of Theory + Internal + Attendance could not be described at
 * all. Components have always been a LIST in the database; only the screen
 * insisted there were two of them.
 *
 * `exam_mark_distributions` is the school's own library: "Theory 75/27",
 * "Internal 25/8", "Attendance 4/0", "half subject 50/18". Applying a scheme
 * creates one component per chosen part, and the marks grid then renders one
 * column per part with no further configuration — it has always taken its
 * shape from the data.
 */
class MarkSchemeTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;
    private AssessmentSubject $subject;

    /** @var array<string,int> */
    private array $parts = [];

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

        foreach ([['Science', 1], ['Maths', 2]] as [$name, $id]) {
            DB::table('subjects')->insert([
                'id' => $id, 'tenant_id' => $this->tenant->id, 'name' => $name,
                'theory_full_marks' => 100, 'theory_pass_marks' => 40,
                'practical_full_marks' => 0, 'practical_pass_marks' => 0,
                'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // The school's library, as it stands in the live database.
        foreach ([
            ['Theory', 'theory', 75, 27],
            ['Internal', 'practical', 25, 8],
            ['Attendance', 'practical', 4, 0],
            ['half subject', 'theory', 50, 18],
        ] as $i => [$name, $component, $full, $pass]) {
            $this->parts[$name] = DB::table('exam_mark_distributions')->insertGetId([
                'tenant_id' => $this->tenant->id, 'name' => $name, 'component' => $component,
                'full_marks' => $full, 'pass_marks' => $pass, 'sort_order' => $i + 1,
                'status' => 1, 'created_by' => $this->admin->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->subject = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 1, 'full_marks' => 100,
        ]);
        AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => 2, 'full_marks' => 100,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function components(?AssessmentSubject $subject = null)
    {
        return AssessmentComponent::where('assessment_subject_id', ($subject ?? $this->subject)->id)
            ->orderBy('sort_order')->get();
    }

    // ── Applying a scheme ────────────────────────────────────────────────────

    public function test_a_paper_can_have_more_than_theory_and_practical(): void
    {
        // The whole point: three parts, which two fixed boxes could not express.
        app(MarkSchemeService::class)->apply($this->subject, [
            $this->parts['Theory'], $this->parts['Internal'], $this->parts['Attendance'],
        ]);

        $this->assertSame(
            ['Theory', 'Internal', 'Attendance'],
            $this->components()->pluck('name')->all()
        );
    }

    public function test_the_subject_total_follows_its_parts(): void
    {
        // Or the ledger and the grid disagree about the denominator.
        app(MarkSchemeService::class)->apply($this->subject, [
            $this->parts['Theory'], $this->parts['Internal'], $this->parts['Attendance'],
        ]);

        $this->assertEqualsWithDelta(104.0, $this->subject->fresh()->full_marks, 0.01);
    }

    public function test_the_school_keeps_its_own_names_and_the_engine_its_own_types(): void
    {
        // A pass rule reads component_type, not the school's label — so the
        // library's classification carries through while the name stays theirs.
        app(MarkSchemeService::class)->apply($this->subject, [
            $this->parts['Theory'], $this->parts['Attendance'],
        ]);

        $attendance = $this->components()->firstWhere('name', 'Attendance');

        $this->assertSame('Attendance', $attendance->name);
        $this->assertSame('practical', $attendance->component_type);
    }

    public function test_applying_replaces_rather_than_merges(): void
    {
        // Merging would leave an orphan column quietly adding marks to every
        // total for the rest of the exam.
        $service = app(MarkSchemeService::class);

        $service->apply($this->subject, [$this->parts['Theory'], $this->parts['Internal']]);
        $service->apply($this->subject, [$this->parts['half subject']]);

        $this->assertSame(['half subject'], $this->components()->pluck('name')->all());
        $this->assertEqualsWithDelta(50.0, $this->subject->fresh()->full_marks, 0.01);
    }

    public function test_choosing_nothing_is_refused(): void
    {
        $this->expectException(MarkSchemeException::class);
        app(MarkSchemeService::class)->apply($this->subject, []);
    }

    // ── Not after marks exist ────────────────────────────────────────────────

    public function test_a_paper_with_marks_keeps_its_scheme(): void
    {
        // Changing the shape after marks exist strands them: a mark entered out
        // of 25 sitting under a column that is now out of 4.
        $service = app(MarkSchemeService::class);
        $service->apply($this->subject, [$this->parts['Theory'], $this->parts['Internal']]);

        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1,
        ]);
        app(EntryService::class)->record(
            $this->components()->first(), $student->id, 60.0, EntryStatus::Entered, $this->admin
        );

        $this->expectException(MarkSchemeException::class);
        $service->apply($this->subject->fresh('components'), [$this->parts['half subject']]);
    }

    public function test_one_started_subject_does_not_block_the_others(): void
    {
        $service = app(MarkSchemeService::class);
        $service->apply($this->subject, [$this->parts['Theory']]);

        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 1,
        ]);
        app(EntryService::class)->record(
            $this->components()->first(), $student->id, 60.0, EntryStatus::Entered, $this->admin
        );

        $out = $service->applyToClass($this->assessment, 7, null, [$this->parts['half subject']]);

        $this->assertSame(1, $out['applied']);      // Maths went through
        $this->assertSame(['Science'], $out['skipped']);
    }

    // ── Through the screen ───────────────────────────────────────────────────

    public function test_a_scheme_can_be_applied_to_a_whole_class_at_once(): void
    {
        // A terminal exam is marked the same way across a class's subjects, and
        // setting that once per paper for eight subjects is the work this
        // removes.
        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/subjects/apply-scheme'), [
                'class' => 7,
                'parts' => [$this->parts['Theory'], $this->parts['Internal']],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        foreach (AssessmentSubject::where('assessment_id', $this->assessment->id)->get() as $subject) {
            $this->assertSame(['Theory', 'Internal'], $this->components($subject)->pluck('name')->all());
        }
    }

    public function test_the_routine_offers_the_schools_own_schemes(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/schedule?class=7'))
            ->assertOk()
            ->assertSee('Apply a mark scheme')
            ->assertSee('Attendance')
            ->assertSee('half subject');
    }

    public function test_the_marks_grid_grows_a_column_per_part(): void
    {
        // The grid has always taken its shape from the data; nothing about it
        // had to change for this to work.
        app(MarkSchemeService::class)->apply($this->subject, [
            $this->parts['Theory'], $this->parts['Internal'], $this->parts['Attendance'],
        ]);

        $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => 7, 'roll_number' => 1]);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant,
                'admin/assessment/'.$this->assessment->id.'/entry?subject='.$this->subject->id))
            ->assertOk()
            ->assertSee('Theory')
            ->assertSee('Internal')
            ->assertSee('Attendance');
    }
}
