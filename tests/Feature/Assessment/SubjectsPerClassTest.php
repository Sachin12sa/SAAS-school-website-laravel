<?php

namespace Tests\Feature\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\SubjectSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase F — a subject on an exam belongs to a CLASS.
 *
 * `assessment_subjects` used to be keyed (assessment, subject): one row meant
 * one subject for the whole exam. That cannot express what every school does.
 *
 *   - Class 10 sits Accountancy; Class 11 sits Physics. One union list was
 *     forced onto both, so each saw papers it does not take.
 *   - Class 10 sits Maths on Sunday and Class 11 on Monday. Sittings hang off
 *     the subject row, so one row meant one date for everybody.
 *   - Class 10 Maths is out of 100 and Class 5 Maths out of 50. The old shape
 *     had to pick one and call the difference a "conflict".
 *
 * And nobody types any of it. The school already recorded which subjects each
 * class studies; the exam reads that.
 */
class SubjectsPerClassTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private int $classTen;
    private int $classEleven;
    private int $sectionTen;
    private int $sectionEleven;

    /** @var array<string,int> subject name → id */
    private array $subjects = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $now = now();

        foreach (['Accountancy' => 75, 'Physics' => 100, 'Maths' => 100] as $name => $full) {
            $this->subjects[$name] = DB::table('subjects')->insertGetId([
                'tenant_id' => $this->tenant->id, 'name' => $name,
                'theory_full_marks' => $full, 'theory_pass_marks' => (int) ($full * 0.35),
                'practical_full_marks' => 0, 'practical_pass_marks' => 0,
                'calculate_marks' => 1,
                // 0 is ACTIVE on subjects. The seeder wrote 1 and made every
                // subject in the school invisible; that is worth stating here.
                'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        [$this->classTen, $this->sectionTen]       = $this->makeClass('10');
        [$this->classEleven, $this->sectionEleven] = $this->makeClass('11');

        // Class 10 studies Accountancy and Maths; Class 11 studies Physics and
        // Maths. Maths is shared — and is the interesting case.
        $this->assign($this->classTen, $this->sectionTen, ['Accountancy', 'Maths']);
        $this->assign($this->classEleven, $this->sectionEleven, ['Physics', 'Maths']);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── Fixture ──────────────────────────────────────────────────────────────

    /** @return array{0:int,1:int} [class id, section id] */
    private function makeClass(string $name): array
    {
        $now = now();

        $classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Class '.$name,
            'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $sectionId = DB::table('class_sections')->insertGetId([
            'tenant_id' => $this->tenant->id, 'class_id' => $classId, 'name' => 'A',
            'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return [$classId, $sectionId];
    }

    /** @param array<int,string> $names */
    private function assign(int $classId, int $sectionId, array $names): void
    {
        $now = now();

        foreach ($names as $name) {
            DB::table('class_subjects')->insert([
                'tenant_id' => $this->tenant->id,
                'class_id' => $classId, 'section_id' => $sectionId,
                'subject_id' => $this->subjects[$name],
                // 0 is ACTIVE here too.
                'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    private function examCovering(array $classIds, ?int $sectionId = null): Assessment
    {
        $assessment = Assessment::create(['name' => 'First Terminal']);

        foreach ($classIds as $classId) {
            AssessmentScope::create([
                'assessment_id' => $assessment->id,
                'class_id'      => $classId,
                'section_id'    => $sectionId,
            ]);
        }

        return $assessment->fresh('scopes');
    }

    /** @return array<int,string> "Class 10: Maths" for every subject on the exam */
    private function listing(Assessment $assessment): array
    {
        return AssessmentSubject::where('assessment_id', $assessment->id)
            ->get()
            ->map(function ($row) {
                $class = $row->class_id
                    ? DB::table('classes')->where('id', $row->class_id)->value('name')
                    : 'ALL';
                $name = DB::table('subjects')->where('id', $row->subject_id)->value('name');

                return $class.': '.$name;
            })
            ->sort()->values()->all();
    }

    // ── Each class gets its own subjects ─────────────────────────────────────

    public function test_each_class_gets_the_subjects_it_actually_studies(): void
    {
        $assessment = $this->examCovering([$this->classTen, $this->classEleven]);

        app(SubjectSyncService::class)->sync($assessment);

        // Not a union. Class 10 must not be given Physics, and Class 11 must
        // not be given Accountancy — a paper a class does not sit.
        $this->assertSame([
            'Class 10: Accountancy',
            'Class 10: Maths',
            'Class 11: Maths',
            'Class 11: Physics',
        ], $this->listing($assessment));
    }

    public function test_a_shared_subject_becomes_one_row_per_class(): void
    {
        // Maths is studied by both. Two rows, because each class sits its own
        // paper on its own day and can be marked out of its own total.
        $assessment = $this->examCovering([$this->classTen, $this->classEleven]);

        app(SubjectSyncService::class)->sync($assessment);

        $maths = AssessmentSubject::where('assessment_id', $assessment->id)
            ->where('subject_id', $this->subjects['Maths'])
            ->get();

        $this->assertCount(2, $maths);
        $this->assertEqualsCanonicalizing(
            [$this->classTen, $this->classEleven],
            $maths->pluck('class_id')->all()
        );
    }

    public function test_syncing_twice_adds_nothing_the_second_time(): void
    {
        $assessment = $this->examCovering([$this->classTen, $this->classEleven]);

        $first  = app(SubjectSyncService::class)->sync($assessment);
        $second = app(SubjectSyncService::class)->sync($assessment->fresh('scopes'));

        $this->assertSame(4, $first['added']);
        $this->assertSame(0, $second['added']);
        $this->assertSame(4, $second['skipped']);
    }

    public function test_marks_come_from_the_subject_rather_than_being_retyped(): void
    {
        // Accountancy is out of 75 in the subject master. Nobody should have to
        // tell the exam that again — the commonest way an exam ends up marked
        // out of the wrong total is somebody retyping it.
        $assessment = $this->examCovering([$this->classTen]);

        app(SubjectSyncService::class)->sync($assessment);

        $accountancy = AssessmentSubject::where('assessment_id', $assessment->id)
            ->where('subject_id', $this->subjects['Accountancy'])
            ->first();

        $this->assertEqualsWithDelta(75, $accountancy->full_marks, 0.01);
    }

    // ── The bug that made exams come out empty ───────────────────────────────

    public function test_a_whole_class_scope_finds_subjects_held_against_sections(): void
    {
        // mySubject($class, null) means "rows with no section", which for a
        // school that files every subject under a section returns NOTHING. An
        // exam scoped to a whole class then came out with no papers at all —
        // no marks to enter, no routine, no students.
        //
        // "The whole class" must mean every section of it.
        $assessment = $this->examCovering([$this->classTen]);   // no section

        $out = app(SubjectSyncService::class)->sync($assessment);

        $this->assertSame(2, $out['added'], 'A whole-class scope found no subjects.');
        $this->assertSame(['Class 10: Accountancy', 'Class 10: Maths'], $this->listing($assessment));
    }

    public function test_an_inactive_assignment_is_left_off(): void
    {
        // status 1 is Inactive. A school that retired a subject must not have
        // it reappear on the next exam.
        DB::table('class_subjects')
            ->where('class_id', $this->classTen)
            ->where('subject_id', $this->subjects['Accountancy'])
            ->update(['status' => 1]);

        $assessment = $this->examCovering([$this->classTen]);
        app(SubjectSyncService::class)->sync($assessment);

        $this->assertSame(['Class 10: Maths'], $this->listing($assessment));
    }

    // ── Keeping the exam in step with its classes ────────────────────────────

    public function test_dropping_a_class_takes_its_untouched_subjects_with_it(): void
    {
        $assessment = $this->examCovering([$this->classTen, $this->classEleven]);
        app(SubjectSyncService::class)->sync($assessment);

        AssessmentScope::where('assessment_id', $assessment->id)
            ->where('class_id', $this->classEleven)
            ->delete();

        $out = app(SubjectSyncService::class)->prune($assessment->fresh('scopes'));

        // Leaving them behind would show a teacher a grid for a class that is
        // no longer sitting the exam.
        $this->assertSame(2, $out['removed']);
        $this->assertSame(['Class 10: Accountancy', 'Class 10: Maths'], $this->listing($assessment));
    }

    public function test_a_subject_with_marks_entered_survives_a_prune(): void
    {
        $assessment = $this->examCovering([$this->classTen, $this->classEleven]);
        app(SubjectSyncService::class)->sync($assessment);

        $physics = AssessmentSubject::where('assessment_id', $assessment->id)
            ->where('subject_id', $this->subjects['Physics'])
            ->first();

        $student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => $this->classEleven, 'section_id' => $this->sectionEleven,
        ]);

        app(\App\Services\Assessment\EntryService::class)
            ->record($physics, $student->id, 55.0, \App\Enums\EntryStatus::Entered, $this->admin);

        AssessmentScope::where('assessment_id', $assessment->id)
            ->where('class_id', $this->classEleven)
            ->delete();

        $out = app(SubjectSyncService::class)->prune($assessment->fresh('scopes'));

        // Deleting entered marks to tidy a subject list is never the right trade.
        $this->assertSame(1, $out['removed']);       // Maths went, Physics stayed
        $this->assertCount(1, $out['kept']);
        $this->assertStringContainsString('Physics', $out['kept'][0]);
        $this->assertNotNull($physics->fresh());
    }

    public function test_rebuilding_replaces_untouched_subjects_from_the_classes(): void
    {
        $assessment = $this->examCovering([$this->classTen]);

        // A subject added by hand against no class — what an exam built before
        // subjects were keyed by class looks like.
        AssessmentSubject::create([
            'assessment_id' => $assessment->id,
            'subject_id'    => $this->subjects['Physics'],
            'full_marks'    => 100,
        ]);

        $out = app(SubjectSyncService::class)->rebuild($assessment);

        $this->assertSame(1, $out['removed']);
        $this->assertSame(['Class 10: Accountancy', 'Class 10: Maths'], $this->listing($assessment));
    }

    public function test_a_hand_added_subject_is_not_duplicated_by_a_sync(): void
    {
        // A row with no class covers every class on the exam, so the sync must
        // not add a per-class copy beside it and show the subject twice.
        $assessment = $this->examCovering([$this->classTen]);

        AssessmentSubject::create([
            'assessment_id' => $assessment->id,
            'subject_id'    => $this->subjects['Maths'],
            'full_marks'    => 100,
        ]);

        app(SubjectSyncService::class)->sync($assessment);

        $this->assertCount(1, AssessmentSubject::where('assessment_id', $assessment->id)
            ->where('subject_id', $this->subjects['Maths'])->get());
    }

    // ── The screens ──────────────────────────────────────────────────────────

    /** The AssessmentSubject id for a class/subject pair on this exam. */
    private function paperId(Assessment $assessment, int $classId, string $subject): int
    {
        return (int) AssessmentSubject::where('assessment_id', $assessment->id)
            ->where('class_id', $classId)
            ->where('subject_id', $this->subjects[$subject])
            ->value('id');
    }

    public function test_the_routine_shows_only_the_chosen_classs_subjects(): void
    {
        $assessment = $this->examCovering([$this->classTen, $this->classEleven]);
        app(SubjectSyncService::class)->sync($assessment);

        $html = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/schedule?class='.$this->classTen))
            ->assertOk()
            ->getContent();

        // Asserted on the schedulable ROW, not on the subject's name appearing
        // anywhere on the page. The screen also offers a dropdown of subjects
        // the class could be given, which legitimately names Physics — a blunt
        // string match cannot tell the two apart, and the thing that actually
        // matters is that Physics has no date field for Class 10.
        $this->assertStringContainsString(
            'rows['.$this->paperId($assessment, $this->classTen, 'Accountancy').']',
            $html,
            "Class 10's own paper is missing from its routine."
        );
        $this->assertStringNotContainsString(
            'rows['.$this->paperId($assessment, $this->classEleven, 'Physics').']',
            $html,
            'Class 10 was offered a date for a paper it does not sit.'
        );
    }

    public function test_the_marks_grid_shows_only_the_chosen_classs_subjects(): void
    {
        $assessment = $this->examCovering([$this->classTen, $this->classEleven]);
        app(SubjectSyncService::class)->sync($assessment);

        $html = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/entry?class='.$this->classEleven))
            ->assertOk()
            ->getContent();

        // Same reasoning: the subject TAB is what decides whose marks can be
        // entered here.
        $this->assertStringContainsString(
            'subject='.$this->paperId($assessment, $this->classEleven, 'Physics'),
            $html
        );
        $this->assertStringNotContainsString(
            'subject='.$this->paperId($assessment, $this->classTen, 'Accountancy'),
            $html,
            'Class 11 was offered a marks grid for a paper it does not sit.'
        );
    }

    public function test_creating_an_exam_brings_its_subjects_with_it(): void
    {
        // The whole point. An exam officer picks the classes and the papers are
        // already there — no second screen, no eighty rows retyped.
        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment'), [
                'name'       => 'Second Terminal',
                'type'       => 'examination',
                'class_ids'  => [$this->classTen, $this->classEleven],
                'scope_mode' => 'k12',
            ])
            ->assertRedirect();

        $assessment = Assessment::where('name', 'Second Terminal')->firstOrFail();

        $this->assertSame([
            'Class 10: Accountancy',
            'Class 10: Maths',
            'Class 11: Maths',
            'Class 11: Physics',
        ], $this->listing($assessment));
    }

    public function test_adding_a_class_later_brings_its_subjects_too(): void
    {
        $assessment = $this->examCovering([$this->classTen]);
        app(SubjectSyncService::class)->sync($assessment);

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/scopes'), [
                'class_id' => $this->classEleven,
            ])
            ->assertRedirect();

        $this->assertSame([
            'Class 10: Accountancy',
            'Class 10: Maths',
            'Class 11: Maths',
            'Class 11: Physics',
        ], $this->listing($assessment));
    }

    public function test_adding_a_missing_paper_from_the_routine_saves_it_to_the_class(): void
    {
        // The real case: building a routine and spotting the class is short a
        // paper. It must land in class_subjects, not only on this exam —
        // otherwise the school's own records say the class does not study it,
        // and the timetable and the next exam disagree with this one.
        $assessment = $this->examCovering([$this->classTen]);
        app(SubjectSyncService::class)->sync($assessment);

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/subjects/add-to-class'), [
                'class_id'   => $this->classTen,
                'subject_id' => $this->subjects['Physics'],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('class_subjects', [
            'class_id'   => $this->classTen,
            'subject_id' => $this->subjects['Physics'],
            'status'     => 0,        // active, or it would be invisible again
            'is_delete'  => 0,
        ]);

        $this->assertContains('Class 10: Physics', $this->listing($assessment));
    }

    public function test_a_paper_cannot_be_added_to_a_class_not_on_the_exam(): void
    {
        // Otherwise the routine screen becomes a way to edit any class in the
        // school from inside an exam that has nothing to do with it.
        $assessment = $this->examCovering([$this->classTen]);

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/subjects/add-to-class'), [
                'class_id'   => $this->classEleven,
                'subject_id' => $this->subjects['Accountancy'],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('class_subjects', [
            'class_id'   => $this->classEleven,
            'subject_id' => $this->subjects['Accountancy'],
        ]);
    }

    public function test_an_exam_whose_classes_have_no_subjects_says_so(): void
    {
        // Silence here is how an exam officer ends up staring at an empty marks
        // screen with no idea what to fix.
        [$empty] = $this->makeClass('12');

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment'), [
                'name'       => 'Third Terminal',
                'type'       => 'examination',
                'class_ids'  => [$empty],
                'scope_mode' => 'k12',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    // ── The ledger reads one class at a time ─────────────────────────────────

    /** Marks + calculates so there is something to put in a ledger. */
    private function calculatedExam(): Assessment
    {
        $assessment = $this->examCovering([$this->classTen, $this->classEleven]);
        app(SubjectSyncService::class)->sync($assessment);

        foreach ([[$this->classTen, $this->sectionTen], [$this->classEleven, $this->sectionEleven]] as $i => [$classId, $sectionId]) {
            $student = $this->createTenantUser($this->tenant, [
                'user_type' => 3, 'class_id' => $classId, 'section_id' => $sectionId,
                'roll_number' => $i + 1, 'admission_number' => 'ADM-'.($i + 1),
            ]);

            foreach (AssessmentSubject::where('assessment_id', $assessment->id)->where('class_id', $classId)->get() as $paper) {
                app(\App\Services\Assessment\EntryService::class)
                    ->record($paper, $student->id, 60.0, \App\Enums\EntryStatus::Entered, $this->admin);
            }
        }

        app(\App\Services\Assessment\CalculationService::class)->calculate($assessment);

        return $assessment;
    }

    public function test_the_ledger_columns_are_one_classs_papers_not_every_classs(): void
    {
        // Without this a six-class exam renders every class's papers as columns
        // with each row filling only its own — a wide, mostly-blank table that
        // also ranks children of different classes against each other.
        $assessment = $this->calculatedExam();

        $data = app(\App\Services\Assessment\AnalyticsService::class)
            ->detail($assessment, $this->classTen);

        $this->assertEqualsCanonicalizing(
            ['Accountancy', 'Maths'],
            $data['subjects']->map(fn ($s) => DB::table('subjects')->where('id', $s->subject_id)->value('name'))->all()
        );

        // And only that class's students.
        $this->assertCount(1, $data['rows']);
        $this->assertSame($this->classTen, (int) $data['rows']->first()['overall']->class_id);
    }

    public function test_the_ledger_defaults_to_a_class_rather_than_showing_them_all(): void
    {
        $assessment = $this->calculatedExam();

        $response = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/ledger'))
            ->assertOk();

        // A ledger of one class is always readable; a ledger of six never is.
        $this->assertNotNull($response->viewData('classId'));
        $this->assertCount(2, $response->viewData('subjects'));
    }

    public function test_the_ledger_export_hands_back_the_class_on_screen(): void
    {
        // A ledger narrowed to Class 10 that silently exports six classes is
        // the kind of surprise that gets pasted into a report unnoticed.
        $assessment = $this->calculatedExam();

        $csv = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant,
                'admin/assessment/'.$assessment->id.'/ledger/export?class='.$this->classEleven))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Physics', $csv);
        $this->assertStringNotContainsString('Accountancy', $csv);
        $this->assertStringContainsString('ADM-2', $csv);
        $this->assertStringNotContainsString('ADM-1,', $csv);
    }

    public function test_the_export_writes_absent_as_a_word_not_a_zero(): void
    {
        // A zero in a spreadsheet gets averaged by whoever opens it next.
        $assessment = $this->calculatedExam();

        $paper = AssessmentSubject::where('assessment_id', $assessment->id)
            ->where('class_id', $this->classEleven)
            ->where('subject_id', $this->subjects['Physics'])
            ->first();

        $student = User::where('class_id', $this->classEleven)->where('user_type', 3)->first();

        app(\App\Services\Assessment\EntryService::class)
            ->record($paper, $student->id, null, \App\Enums\EntryStatus::Absent, $this->admin);
        app(\App\Services\Assessment\CalculationService::class)->calculate($assessment);

        $csv = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant,
                'admin/assessment/'.$assessment->id.'/ledger/export?class='.$this->classEleven))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('ABSENT', $csv);
    }

    // ── Switching class must not 404 ─────────────────────────────────────────

    public function test_switching_class_falls_back_instead_of_404ing(): void
    {
        // The class selector carries the current subject through as a hidden
        // field, so changing class submits a subject belonging to the class you
        // just LEFT. That is the ordinary consequence of switching, not an
        // error — and it produced a bare 404 on a link the app generated itself.
        $assessment = $this->examCovering([$this->classTen, $this->classEleven]);
        app(SubjectSyncService::class)->sync($assessment);

        $classTenPaper = $this->paperId($assessment, $this->classTen, 'Accountancy');

        $response = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id
                .'/entry?subject='.$classTenPaper.'&class='.$this->classEleven))
            ->assertOk();

        // Landed on a Class 11 paper rather than nothing at all.
        $this->assertSame($this->classEleven, (int) $response->viewData('subject')->class_id);
    }

    public function test_a_subject_from_another_assessment_still_404s(): void
    {
        // The fallback must not become a way to probe ids: only a subject that
        // is genuinely theirs, merely filtered out by the class, is forgiven.
        $assessment = $this->examCovering([$this->classTen]);
        app(SubjectSyncService::class)->sync($assessment);

        $other = $this->examCovering([$this->classEleven]);
        app(SubjectSyncService::class)->sync($other);

        $strangerPaper = $this->paperId($other, $this->classEleven, 'Physics');

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id
                .'/entry?subject='.$strangerPaper))
            ->assertNotFound();
    }

    public function test_a_subject_that_is_not_theirs_still_404s(): void
    {
        $teacher = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['assessment_view'],
        ]);

        $assessment = $this->examCovering([$this->classTen]);
        app(SubjectSyncService::class)->sync($assessment);

        $this->actingAs($teacher)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id
                .'/entry?subject='.$this->paperId($assessment, $this->classTen, 'Accountancy')))
            // Not their paper: they are turned away, and learn nothing about
            // what the assessment contains.
            ->assertRedirect();
    }
}
