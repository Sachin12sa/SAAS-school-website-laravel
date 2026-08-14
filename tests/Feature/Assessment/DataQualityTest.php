<?php

namespace Tests\Feature\Assessment;

use App\Enums\EntryStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentComponent;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\DataQualityService;
use App\Services\Assessment\EntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * G9 — what is probably wrong with an exam's marks, before anybody publishes.
 *
 * The module already refuses the impossible: a mark over the maximum, an
 * absence carrying a number. What it could not do is notice the SUSPICIOUS —
 * a whole column pasted with one value, a subject nobody passed because its
 * maximum was typed as 50 instead of 100, absences recorded as zeros. None of
 * those breaks a rule; all of them produce a wrong report card.
 *
 * Every finding here is a QUESTION, never an error. A genuinely uniform class
 * and a genuinely hard paper both exist, so nothing is blocked or corrected.
 * The value is timing: after publication a wrong mark costs a correction
 * request, a review, a recalculation and a re-issued result. Before it, it
 * costs retyping one number.
 */
class DataQualityTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;

    /** @var array<int,User> */
    private array $students = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        foreach ([1 => 'Science', 2 => 'Maths', 3 => 'English', 4 => 'Nepali'] as $id => $name) {
            DB::table('subjects')->insert([
                'id' => $id, 'tenant_id' => $this->tenant->id, 'name' => $name,
                'theory_full_marks' => 100, 'theory_pass_marks' => 40,
                'practical_full_marks' => 0, 'practical_pass_marks' => 0,
                'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
                'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);

        for ($i = 1; $i <= 8; $i++) {
            $this->students[$i] = $this->createTenantUser($this->tenant, [
                'user_type' => 3, 'class_id' => 7, 'roll_number' => $i,
            ]);
        }
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function subject(int $subjectId, float $full = 100, float $pass = 40): AssessmentSubject
    {
        return AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'class_id' => 7,
            'subject_id' => $subjectId, 'full_marks' => $full, 'pass_marks' => $pass,
        ]);
    }

    /** @param array<int,float|null> $marks roll => mark */
    private function enter(AssessmentSubject $subject, array $marks, EntryStatus $status = EntryStatus::Entered): void
    {
        foreach ($marks as $roll => $mark) {
            app(EntryService::class)->record(
                $subject, $this->students[$roll]->id,
                $status->expectsValue() ? $mark : null, $status, $this->admin
            );
        }
    }

    /** @return \Illuminate\Support\Collection */
    private function checks(): \Illuminate\Support\Collection
    {
        return app(DataQualityService::class)->inspect($this->assessment)['checks'];
    }

    private function finds(string $needle): bool
    {
        return $this->checks()->contains(fn ($c) => str_contains($c['detail'], $needle)
            || str_contains($c['why'], $needle));
    }

    // ── The setup itself ─────────────────────────────────────────────────────

    public function test_components_that_do_not_add_up_to_the_subject_are_flagged(): void
    {
        // The most consequential silent fault in the module: every percentage
        // for the subject is worked out against a denominator that does not
        // match the marks people actually entered.
        $subject = $this->subject(1, full: 100);
        AssessmentComponent::create([
            'assessment_subject_id' => $subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75,
        ]);
        AssessmentComponent::create([
            'assessment_subject_id' => $subject->id, 'name' => 'Practical',
            'component_type' => 'practical', 'full_marks' => 10,      // should be 25
        ]);

        $this->assertTrue($this->finds('add up to 85'));
    }

    public function test_components_that_do_add_up_are_not_flagged(): void
    {
        $subject = $this->subject(1, full: 100);
        AssessmentComponent::create([
            'assessment_subject_id' => $subject->id, 'name' => 'Theory',
            'component_type' => 'theory', 'full_marks' => 75,
        ]);
        AssessmentComponent::create([
            'assessment_subject_id' => $subject->id, 'name' => 'Practical',
            'component_type' => 'practical', 'full_marks' => 25,
        ]);

        $this->assertFalse($this->finds('add up to'));
    }

    // ── What the marks look like ─────────────────────────────────────────────

    public function test_a_column_pasted_with_one_value_is_flagged(): void
    {
        // Occasionally a real result for a short quiz. Far more often a value
        // dragged down a spreadsheet column.
        $subject = $this->subject(1);
        $this->enter($subject, [1 => 60, 2 => 60, 3 => 60, 4 => 60, 5 => 60, 6 => 60]);

        $this->assertTrue($this->finds('exactly 60'));
    }

    public function test_a_normal_spread_is_not_flagged(): void
    {
        $subject = $this->subject(1);
        $this->enter($subject, [1 => 44, 2 => 61, 3 => 78, 4 => 55, 5 => 90, 6 => 38]);

        $this->assertFalse($this->finds('exactly'));
    }

    public function test_a_pile_of_zeros_is_flagged_as_probably_absences(): void
    {
        // The one mistake this whole module exists to prevent, and the one the
        // arithmetic cannot tell apart from a real score.
        $subject = $this->subject(1);
        $this->enter($subject, [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 72, 7 => 65, 8 => 80]);

        $this->assertTrue($this->finds('recorded with exactly 0'));
        $this->assertTrue($this->finds('use the status column'));
    }

    public function test_a_subject_nobody_passed_is_flagged(): void
    {
        // Sometimes a hard paper. More often a subject marked out of the wrong
        // total — 100 typed where the paper was 50.
        $subject = $this->subject(1, full: 100);
        $this->enter($subject, [1 => 20, 2 => 18, 3 => 25, 4 => 30, 5 => 22, 6 => 15]);

        $this->assertTrue($this->finds('No student reached 35%'));
    }

    public function test_a_class_on_full_marks_is_flagged(): void
    {
        $subject = $this->subject(1, full: 50);
        $this->enter($subject, [1 => 50, 2 => 50, 3 => 50, 4 => 50, 5 => 50, 6 => 30, 7 => 28, 8 => 35]);

        $this->assertTrue($this->finds('scored the full 50'));
    }

    public function test_unfinished_entry_is_reported(): void
    {
        // Not a fault, but the thing most often published by accident.
        $subject = $this->subject(1);
        $this->enter($subject, [1 => 60, 2 => 70, 3 => 55, 4 => 80, 5 => 45]);

        $this->assertTrue($this->finds('3 of 8 students have no mark yet'));
    }

    // ── One student against their own record ─────────────────────────────────

    public function test_a_mark_far_below_a_students_own_average_is_questioned(): void
    {
        // The transposition check: 78 typed as 7.8, or 45 as 54. It only works
        // per student, because a class average says nothing about a child who
        // is consistently strong.
        $science = $this->subject(1);
        $maths   = $this->subject(2);
        $english = $this->subject(3);
        $nepali  = $this->subject(4);

        foreach ([$maths, $english, $nepali] as $subject) {
            $this->enter($subject, [1 => 88, 2 => 85, 3 => 90, 4 => 82, 5 => 87]);
        }
        // Roll 1 gets 8 in Science against ~87 elsewhere.
        $this->enter($science, [1 => 8, 2 => 84, 3 => 86, 4 => 80, 5 => 85]);

        $this->assertTrue($this->finds('across their other subjects'));
    }

    public function test_a_consistently_weak_student_is_not_questioned(): void
    {
        // Low everywhere is not an outlier; it is a child who needs help, and
        // flagging it would train people to ignore this screen.
        foreach ([$this->subject(1), $this->subject(2), $this->subject(3), $this->subject(4)] as $subject) {
            $this->enter($subject, [1 => 30, 2 => 84, 3 => 86, 4 => 80, 5 => 85]);
        }

        $this->assertFalse($this->finds('across their other subjects'));
    }

    // ── Restraint ────────────────────────────────────────────────────────────

    public function test_a_tiny_class_says_nothing_about_patterns(): void
    {
        // Three identical marks in a class of three is not a pattern, and a
        // screen that cries wolf is a screen nobody opens twice.
        $subject = $this->subject(1);
        $this->enter($subject, [1 => 60, 2 => 60, 3 => 60]);

        $this->assertFalse($this->finds('exactly 60'));
    }

    public function test_a_clean_exam_reports_nothing(): void
    {
        $subject = $this->subject(1);
        $this->enter($subject, [1 => 44, 2 => 61, 3 => 78, 4 => 55, 5 => 90, 6 => 38, 7 => 72, 8 => 66]);

        $this->assertTrue($this->checks()->isEmpty(), 'A clean exam produced findings: '
            .$this->checks()->pluck('detail')->implode(' | '));
    }

    public function test_absences_are_not_mistaken_for_zeros(): void
    {
        // Recorded properly, an absence must not trip the zeros check — that
        // would punish exactly the behaviour the module wants.
        $subject = $this->subject(1);
        $this->enter($subject, [1 => 44, 2 => 61, 3 => 78, 4 => 55, 5 => 90]);
        $this->enter($subject, [6 => null, 7 => null, 8 => null], EntryStatus::Absent);

        $this->assertFalse($this->finds('recorded with exactly 0'));
    }

    // ── The screen ───────────────────────────────────────────────────────────

    public function test_the_check_screen_lists_findings_without_changing_anything(): void
    {
        $subject = $this->subject(1);
        $this->enter($subject, [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 72, 7 => 65, 8 => 80]);

        $before = \App\Models\Assessment\AssessmentEntry::count();

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/quality?assessment='.$this->assessment->id))
            ->assertOk()
            ->assertSee('Marks Check')
            ->assertSee('recorded with exactly 0');

        // Checking changes nothing — that is what makes it safe to run any time.
        $this->assertSame($before, \App\Models\Assessment\AssessmentEntry::count());
    }

    public function test_a_clean_exam_says_so_plainly(): void
    {
        $subject = $this->subject(1);
        $this->enter($subject, [1 => 44, 2 => 61, 3 => 78, 4 => 55, 5 => 90, 6 => 38, 7 => 72, 8 => 66]);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/quality?assessment='.$this->assessment->id))
            ->assertOk()
            ->assertSee('Nothing stands out')
            // ...without claiming the marks are correct, which it cannot know.
            ->assertSee('not a guarantee');
    }
}
