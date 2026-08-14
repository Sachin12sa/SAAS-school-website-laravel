<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\CalculationService;
use App\Services\Assessment\SubjectSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * G12 — an exam can cover a higher-education level, not only a school class.
 *
 * `assessment_scopes` carried program_id / batch_id / he_section_id from the
 * start, but nothing ever wrote them, no screen offered them, and the roster
 * query read class_id alone. A higher-ed student has no class_id, so the query
 * compared class_id to null, matched nobody, and an HE exam came out with no
 * students and no papers. In the live database that was 101 enrolled students
 * who could not sit an exam at all.
 *
 * The missing piece was the LEVEL. A programme's subjects hang off
 * `subjects.program_level_id`, and a student reaches a level through
 * program_enrollments → level_enrollments. The level does for higher education
 * exactly what a class does for a school: it decides who sits the exam and
 * which papers exist.
 */
class HigherEdExamTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private int $programId;
    private int $levelOne;
    private int $levelTwo;
    private int $batchA;
    private int $batchB;

    /** @var array<string,int> */
    private array $subjects = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $now = now();

        $this->programId = DB::table('programs')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'BBS',
            'duration_years' => 4, 'total_levels' => 8, 'status' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        foreach ([1 => 'levelOne', 2 => 'levelTwo'] as $number => $prop) {
            $this->{$prop} = DB::table('program_levels')->insertGetId([
                'tenant_id' => $this->tenant->id, 'program_id' => $this->programId,
                'level_number' => $number, 'label' => 'Semester '.$number,
                'level_type' => 'semester', 'status' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (['A' => 'batchA', 'B' => 'batchB'] as $name => $prop) {
            $this->{$prop} = DB::table('batches')->insertGetId([
                'tenant_id' => $this->tenant->id, 'program_id' => $this->programId,
                'name' => 'Batch '.$name, 'start_year' => 2024, 'end_year' => 2028,
                'status' => 1, 'created_by' => $this->admin->id,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Subjects belong to a LEVEL, which is how higher education records
        // what a semester teaches.
        foreach ([
            ['Microeconomics', $this->levelOne, 100],
            ['Business Maths',  $this->levelOne, 100],
            ['Macroeconomics', $this->levelTwo, 100],
        ] as [$name, $level, $full]) {
            $this->subjects[$name] = DB::table('subjects')->insertGetId([
                'tenant_id' => $this->tenant->id, 'name' => $name,
                'program_level_id' => $level,
                'theory_full_marks' => $full, 'theory_pass_marks' => 40,
                'practical_full_marks' => 0, 'practical_pass_marks' => 0,
                'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── Fixture ──────────────────────────────────────────────────────────────

    /** A higher-ed student: no class_id, reached through their enrolment. */
    private function heStudent(string $name, int $levelId, int $batchId, string $status = 'enrolled'): User
    {
        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'name' => $name, 'class_id' => null, 'section_id' => null,
            'admission_number' => 'HE-'.$name,
        ]);

        $programEnrollment = DB::table('program_enrollments')->insertGetId([
            'tenant_id' => $this->tenant->id, 'student_id' => $student->id,
            'program_id' => $this->programId, 'batch_id' => $batchId,
            'enrollment_number' => 'PE-'.$student->id, 'enrollment_date' => now()->toDateString(),
            'status' => 'active', 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('level_enrollments')->insert([
            'tenant_id' => $this->tenant->id,
            'program_enrollment_id' => $programEnrollment,
            'program_level_id' => $levelId,
            'symbol_number' => 'SYM-'.$student->id,
            'status' => $status, 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $student;
    }

    private function examCoveringLevel(int $levelId, ?int $batchId = null): Assessment
    {
        $assessment = Assessment::create(['name' => 'Semester Examination']);

        AssessmentScope::create([
            'assessment_id'    => $assessment->id,
            'program_level_id' => $levelId,
            'batch_id'         => $batchId,
        ]);

        return $assessment->fresh('scopes');
    }

    // ── The roster ───────────────────────────────────────────────────────────

    public function test_a_level_exam_finds_the_students_enrolled_on_it(): void
    {
        // The whole bug: a higher-ed student has no class_id, so the old roster
        // query compared class_id to null and returned nobody.
        $sita = $this->heStudent('Sita', $this->levelOne, $this->batchA);
        $ram  = $this->heStudent('Ram', $this->levelOne, $this->batchB);
        $this->heStudent('Hari', $this->levelTwo, $this->batchA);   // another level

        $roster = $this->examCoveringLevel($this->levelOne)->enrolledStudents();

        $this->assertEqualsCanonicalizing(
            [$sita->id, $ram->id],
            $roster->pluck('id')->all()
        );
    }

    public function test_a_batch_narrows_the_roster_without_widening_it(): void
    {
        $sita = $this->heStudent('Sita', $this->levelOne, $this->batchA);
        $this->heStudent('Ram', $this->levelOne, $this->batchB);

        $roster = $this->examCoveringLevel($this->levelOne, $this->batchA)->enrolledStudents();

        $this->assertSame([$sita->id], $roster->pluck('id')->all());
    }

    public function test_a_student_who_has_finished_the_level_is_not_on_the_roster(): void
    {
        // Someone who already passed the level is not sitting its papers again,
        // and listing them produces a roster the exam hall disagrees with.
        // ('withdrawn' is not a value this column allows — enrolled, passed,
        // back, failed are.)
        $sita = $this->heStudent('Sita', $this->levelOne, $this->batchA);
        $this->heStudent('Gone', $this->levelOne, $this->batchA, status: 'passed');

        $roster = $this->examCoveringLevel($this->levelOne)->enrolledStudents();

        $this->assertSame([$sita->id], $roster->pluck('id')->all());
    }

    public function test_one_exam_can_cover_a_school_class_and_a_programme_level(): void
    {
        // A school running Class 12 and a Bachelor's first semester in the same
        // exam week is ordinary, so the two branches must coexist.
        $classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Class 12', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $schoolStudent = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $classId, 'roll_number' => 1,
        ]);
        $heStudent = $this->heStudent('Sita', $this->levelOne, $this->batchA);

        $assessment = $this->examCoveringLevel($this->levelOne);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $classId]);

        $roster = $assessment->fresh('scopes')->enrolledStudents();

        $this->assertEqualsCanonicalizing(
            [$schoolStudent->id, $heStudent->id],
            $roster->pluck('id')->all()
        );
    }

    // ── The papers ───────────────────────────────────────────────────────────

    public function test_a_level_exam_takes_the_subjects_that_level_teaches(): void
    {
        $assessment = $this->examCoveringLevel($this->levelOne);

        $out = app(SubjectSyncService::class)->sync($assessment);

        $this->assertSame(2, $out['added']);

        $papers = AssessmentSubject::where('assessment_id', $assessment->id)->get();

        $this->assertEqualsCanonicalizing(
            [$this->subjects['Microeconomics'], $this->subjects['Business Maths']],
            $papers->pluck('subject_id')->all()
        );
        // Keyed by level, exactly as a school paper is keyed by class.
        $this->assertTrue($papers->every(fn ($p) => (int) $p->program_level_id === $this->levelOne));
        $this->assertTrue($papers->every(fn ($p) => $p->class_id === null));
    }

    public function test_another_levels_subjects_are_not_pulled_in(): void
    {
        $assessment = $this->examCoveringLevel($this->levelOne);
        app(SubjectSyncService::class)->sync($assessment);

        $this->assertNotContains(
            $this->subjects['Macroeconomics'],
            AssessmentSubject::where('assessment_id', $assessment->id)->pluck('subject_id')->all()
        );
    }

    public function test_a_class_filter_never_shows_a_programme_paper(): void
    {
        // Higher-ed papers also carry a null class_id. The leniency in
        // forClass() is for LEGACY rows belonging to no scope at all — being
        // lenient about a level too would put a Bachelor's paper on a Class 10
        // marks grid.
        $classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Class 12', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $assessment = $this->examCoveringLevel($this->levelOne);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $classId]);
        app(SubjectSyncService::class)->sync($assessment->fresh('scopes'));

        $onTheClass = $assessment->subjects()->forClass($classId)->get();

        $this->assertTrue(
            $onTheClass->every(fn ($p) => $p->program_level_id === null),
            'A programme paper appeared on a school class grid.'
        );
    }

    public function test_syncing_twice_adds_nothing_the_second_time(): void
    {
        $assessment = $this->examCoveringLevel($this->levelOne);

        app(SubjectSyncService::class)->sync($assessment);
        $second = app(SubjectSyncService::class)->sync($assessment->fresh('scopes'));

        $this->assertSame(0, $second['added']);
        $this->assertSame(2, $second['skipped']);
    }

    // ── End to end ───────────────────────────────────────────────────────────

    public function test_a_level_exam_runs_the_whole_way_to_a_result(): void
    {
        $sita = $this->heStudent('Sita', $this->levelOne, $this->batchA);
        $assessment = $this->examCoveringLevel($this->levelOne);
        app(SubjectSyncService::class)->sync($assessment);

        foreach (AssessmentSubject::where('assessment_id', $assessment->id)->get() as $paper) {
            app(\App\Services\Assessment\EntryService::class)
                ->record($paper, $sita->id, 72.0, EntryStatus::Entered, $this->admin);
        }

        $out = app(CalculationService::class)->calculate($assessment);

        $this->assertSame(1, $out['students']);

        $result = \App\Models\Assessment\AssessmentResult::where('assessment_id', $assessment->id)
            ->where('student_id', $sita->id)->first();

        $this->assertNotNull($result, 'A higher-ed student produced no result.');
        $this->assertEqualsWithDelta(72.0, $result->percentage, 0.01);
    }

    // ── The screens ──────────────────────────────────────────────────────────

    public function test_a_level_can_be_added_to_an_exam_from_the_assessment_page(): void
    {
        $this->heStudent('Sita', $this->levelOne, $this->batchA);

        $assessment = Assessment::create(['name' => 'Semester Examination']);

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/scopes'), [
                'program_level_id' => $this->levelOne,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Arrives with its papers, exactly as adding a class does.
        $this->assertSame(2, AssessmentSubject::where('assessment_id', $assessment->id)->count());
        $this->assertSame(1, $assessment->fresh('scopes')->enrolledStudents()->count());
    }

    public function test_a_scope_must_name_either_a_class_or_a_level(): void
    {
        $assessment = Assessment::create(['name' => 'Semester Examination']);

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/scopes'), [])
            ->assertSessionHasErrors(['class_id', 'program_level_id']);
    }

    public function test_the_marks_grid_lists_enrolled_students_and_level_papers(): void
    {
        $sita = $this->heStudent('Sita', $this->levelOne, $this->batchA);
        $assessment = $this->examCoveringLevel($this->levelOne);
        app(SubjectSyncService::class)->sync($assessment);

        $response = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/entry'))
            ->assertOk();

        $this->assertSame(1, $response->viewData('students')->total());
        $this->assertCount(2, $response->viewData('subjects'));
        $response->assertSee('Sita');
    }

    public function test_the_routine_lists_the_levels_papers(): void
    {
        $this->heStudent('Sita', $this->levelOne, $this->batchA);
        $assessment = $this->examCoveringLevel($this->levelOne);
        app(SubjectSyncService::class)->sync($assessment);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/schedule'))
            ->assertOk()
            ->assertSee('Microeconomics')
            ->assertSee('Business Maths');
    }

    public function test_the_assessment_page_names_the_level_rather_than_a_class_number(): void
    {
        $assessment = $this->examCoveringLevel($this->levelOne);
        app(SubjectSyncService::class)->sync($assessment);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id))
            ->assertOk()
            // Not "Class #" and not a bare id.
            ->assertSee('BBS — Semester 1')
            ->assertDontSee('Class #');
    }
}
