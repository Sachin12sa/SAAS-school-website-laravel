<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\CalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase E — the module at the size of a real school.
 *
 * Every other test in this suite runs on three students, where an N+1 is
 * invisible: a query per student is three queries. A Nepali secondary school
 * with 1,200 children across 12 subjects turns the same code into tens of
 * thousands of round trips. Calculating results cost 15,008 queries for 300
 * students before this file existed.
 *
 * **How these tests are written, and why not the obvious way.**
 *
 * The obvious test asserts a ceiling: "this screen must take under 40 queries".
 * That is a bad test. Around 45 queries per request here are fixed cost —
 * session, tenancy, permissions, site settings — so a ceiling mostly measures
 * the framework, needs re-tuning whenever middleware changes, and still passes
 * a real N+1 on a small fixture.
 *
 * So each test measures the SAME work at two roll sizes and asserts the
 * DIFFERENCE is small. Fixed cost cancels out, leaving the only question worth
 * asking: does this code cost more per child? A screen that queries per student
 * shows a delta in the hundreds; one that does not shows nearly zero — on any
 * hardware, under any framework version.
 *
 * @group scale
 */
class AssessmentScaleTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    /** The two roll sizes. The gap between them is what every assertion reads. */
    private const SMALL = 20;
    private const LARGE = 200;

    private const SUBJECTS = 12;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;

    /** @var \Illuminate\Support\Collection<int,AssessmentSubject> */
    private $assessmentSubjects;

    private int $seeded = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->seedExam();
        $this->seedStudents(self::SMALL);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── Fixture ──────────────────────────────────────────────────────────────

    private function seedExam(): void
    {
        $now = now();

        $subjects = [];
        for ($i = 1; $i <= self::SUBJECTS; $i++) {
            $subjects[] = [
                'tenant_id' => $this->tenant->id, 'name' => 'Subject '.$i,
                'theory_full_marks' => 100, 'theory_pass_marks' => 40,
                'practical_full_marks' => 0, 'practical_pass_marks' => 0,
                'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
            ];
        }
        DB::table('subjects')->insert($subjects);

        $this->assessment = Assessment::create(['name' => 'Annual Examination']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        $this->assessmentSubjects = DB::table('subjects')
            ->where('tenant_id', $this->tenant->id)->pluck('id')
            ->map(fn ($id) => AssessmentSubject::create([
                'assessment_id' => $this->assessment->id,
                'subject_id'    => $id,
                'full_marks'    => 100,
                'pass_marks'    => 40,
            ]));
    }

    /** Add $n more students, each with a mark in every subject. */
    private function seedStudents(int $n): void
    {
        $now   = now();
        $start = $this->seeded + 1;
        $end   = $this->seeded + $n;

        $students = [];
        for ($i = $start; $i <= $end; $i++) {
            $students[] = [
                'tenant_id' => $this->tenant->id,
                'name' => 'Student', 'last_name' => 'No'.$i,
                'email' => 'student'.$i.'@scale.test',
                'password' => 'x',
                'user_type' => 3, 'class_id' => 7, 'section_id' => 1,
                'roll_number' => $i, 'admission_number' => 'ADM-'.$i,
                'status' => 0, 'is_delete' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        foreach (array_chunk($students, 200) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $ids = DB::table('users')
            ->where('tenant_id', $this->tenant->id)->where('user_type', 3)
            ->whereBetween('roll_number', [$start, $end])
            ->pluck('id');

        $entries = [];
        foreach ($ids as $studentId) {
            foreach ($this->assessmentSubjects as $as) {
                $entries[] = [
                    'tenant_id' => $this->tenant->id,
                    'assessment_id' => $this->assessment->id,
                    'assessment_subject_id' => $as->id,
                    'assessment_component_id' => null,
                    'student_id' => $studentId,
                    'obtained' => 30 + ($studentId % 60),
                    'status' => EntryStatus::Entered->value,
                    'entered_by' => $this->admin->id, 'entered_at' => $now,
                    'is_locked' => 0,
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($entries, 500) as $chunk) {
            DB::table('assessment_entries')->insert($chunk);
        }

        $this->seeded = $end;
    }

    // ── Measurement ──────────────────────────────────────────────────────────

    /**
     * How many queries $work costs.
     *
     * NOT named count(): PHPUnit's TestCase declares count() final. Same trap
     * as session(), result(), post() and seed() before it — a helper named
     * after the thing it does collides with the base class, and the failure is
     * a fatal error rather than a test failure.
     */
    private function measure(callable $work): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $work();
        } finally {
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        return $queries;
    }

    /**
     * Run $work at both roll sizes and assert the extra queries the larger roll
     * costs stay within $budget.
     *
     * A warm-up run is discarded on each side: the first request populates
     * whatever this path caches — site settings, permissions, the grading
     * scale — so the two measured runs compare like with like.
     */
    private function assertScales(callable $work, int $budget, string $what): void
    {
        $work();
        $small = $this->measure($work);

        $this->seedStudents(self::LARGE - self::SMALL);

        $work();
        $large = $this->measure($work);

        $extra = $large - $small;

        $this->assertLessThanOrEqual($budget, $extra, sprintf(
            "%s costs %d extra queries when the roll grows from %d to %d students ".
            "(%d → %d queries). Budget is %d.\n".
            'A cost that grows with the roll is an N+1: eager-load the relation, '.
            'group the lookup, or write in chunks.',
            $what, $extra, self::SMALL, self::LARGE, $small, $large, $budget
        ));
    }

    private function url(string $path): string
    {
        return $this->tenantUrl($this->tenant, $path);
    }

    private function visit(string $path): callable
    {
        return fn () => $this->actingAs($this->admin)->get($this->url($path))->assertOk();
    }

    // ── Writing ──────────────────────────────────────────────────────────────

    public function test_calculating_results_does_not_query_per_student(): void
    {
        // 300 extra students × 12 subjects is 3,600 more rows. Written in
        // chunks of 500 that is a handful of extra statements; the budget
        // allows the chunking and nothing more.
        $this->assertScales(
            fn () => app(CalculationService::class)->calculate($this->assessment),
            20,
            'Calculating results'
        );
    }

    // ── Reading ──────────────────────────────────────────────────────────────

    public function test_the_detail_ledger_does_not_query_per_student(): void
    {
        $this->assertScales(
            function () {
                app(CalculationService::class)->calculate($this->assessment);
                $this->actingAs($this->admin)
                    ->get($this->url('admin/assessment/'.$this->assessment->id.'/ledger'))
                    ->assertOk();
            },
            25,
            'The detail ledger'
        );
    }

    public function test_the_result_analysis_does_not_query_per_student(): void
    {
        $this->assertScales(
            function () {
                app(CalculationService::class)->calculate($this->assessment);
                $this->actingAs($this->admin)
                    ->get($this->url('admin/assessment/'.$this->assessment->id.'/ledger/analysis'))
                    ->assertOk();
            },
            25,
            'The result analysis'
        );
    }

    public function test_the_marks_grid_does_not_query_per_student(): void
    {
        $subject = $this->assessmentSubjects->first();

        $this->assertScales(
            $this->visit('admin/assessment/'.$this->assessment->id.'/entry?subject='.$subject->id),
            3,
            'The marks grid'
        );
    }

    /**
     * The widest screen in the module: every student down, every subject
     * across. It used to render the WHOLE roll, and 300 students × 12 subjects
     * exhausted a 128 MB process building the HTML before the page was ever
     * sent — a real school is four times that.
     *
     * Asserted on the paginator the view receives, not on the markup. Matching
     * rendered names is brittle in a way that has nothing to do with the bug:
     * one view puts a <div> after the name and another puts a space, and a test
     * that breaks on that is testing whitespace, not paging.
     */
    public function test_the_marks_register_does_not_render_the_whole_school(): void
    {
        $this->seedStudents(self::LARGE - self::SMALL);

        $response = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/entry?all=1'))
            ->assertOk();

        $students = $response->viewData('students');

        $this->assertSame(self::LARGE, $students->total());
        $this->assertSame(50, $students->count(), 'The register is rendering more than one page of the roll.');

        // And the size that actually broke: a page whose bytes grow with the
        // roll is the bug, whatever the query count says.
        $this->assertLessThan(
            2_500_000,
            strlen($response->getContent()),
            'The marks register page grows with the roll — it exhausted 128 MB at 300 students.'
        );
    }

    public function test_the_marks_grid_pages_rather_than_rendering_every_student(): void
    {
        $this->seedStudents(self::LARGE - self::SMALL);
        $subject = $this->assessmentSubjects->first();

        $students = $this->actingAs($this->admin)
            ->get($this->url('admin/assessment/'.$this->assessment->id.'/entry?subject='.$subject->id))
            ->assertOk()
            ->viewData('students');

        $this->assertSame(self::LARGE, $students->total());
        $this->assertSame(50, $students->count());
    }

    public function test_the_work_queues_do_not_query_per_student(): void
    {
        $this->assertScales($this->visit('admin/assessment/marks'), 3, 'The marks hub');
    }

    public function test_the_results_queue_does_not_query_per_student(): void
    {
        $this->assertScales($this->visit('admin/assessment/results'), 3, 'The results hub');
    }

    public function test_the_assessment_list_does_not_query_per_student(): void
    {
        $this->assertScales($this->visit('admin/assessment'), 3, 'The assessment list');
    }

    public function test_the_marks_check_does_not_query_per_student(): void
    {
        // The screen that finds problems must not be the slowest in the module.
        // It reads every entry once and does the rest in memory.
        $this->assertScales(
            fn () => app(\App\Services\Assessment\DataQualityService::class)->inspect($this->assessment),
            3,
            'The marks check'
        );
    }

    // ── Import ───────────────────────────────────────────────────────────────

    public function test_checking_an_import_file_does_not_query_per_row(): void
    {
        $subject = $this->assessmentSubjects->first();

        // Checking a file must read the roll ONCE and match in memory. A lookup
        // per row would make the preview slower than typing the marks it saves.
        $upload = function () use ($subject) {
            $csv = "admission_number,Marks\n";
            for ($i = 1; $i <= $this->seeded; $i++) {
                $csv .= 'ADM-'.$i.",55\n";
            }
            $path = tempnam(sys_get_temp_dir(), 'scale').'.csv';
            file_put_contents($path, $csv);

            $this->actingAs($this->admin)
                ->post($this->url('admin/assessment/'.$this->assessment->id.'/import/preview'), [
                    'subject' => $subject->id,
                    'file'    => new \Illuminate\Http\UploadedFile($path, 'marks.csv', 'text/csv', null, true),
                ])->assertOk();
        };

        $this->assertScales($upload, 3, 'Checking an import file');
    }
}
