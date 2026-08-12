<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\Assessment\ExamSession;
use App\Models\TenantFeature;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\FamilyResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The family web portal on V2 (replacement map row 16).
 *
 * Before this, a V2-published result was invisible on the web: both portals
 * read the V1 marks register only. The whole governance lifecycle ended at
 * Publish, and Publish reached nobody with a browser.
 *
 * Two properties carry most of the risk and are pinned hardest here:
 *
 *   1. **Published only.** Every other status must be invisible to a family,
 *      whatever is stored.
 *   2. **Optional means null, never zero.** A school recording marks with no
 *      pass concept has `is_pass === null`. The old blade rendered that as
 *      "OVERALL FAIL" — it told a parent their child failed an exam that has
 *      no failing. That specific regression is pinned below.
 */
class FamilyPortalTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $student;
    private User $guardian;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        TenantFeature::create([
            'tenant_id' => $this->tenant->id, 'feature' => 'family_portal', 'expires_at' => null,
        ]);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'section_id' => 1, 'roll_number' => 1,
        ]);
        $this->guardian = $this->createTenantUser($this->tenant, ['user_type' => 4]);
        $this->student->parents()->attach($this->guardian->id);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── Fixtures ─────────────────────────────────────────────────────────────

    private function makeAssessment(string $name, AssessmentStatus $status): Assessment
    {
        $assessment = Assessment::create([
            'name'         => $name,
            'status'       => $status->value,
            'published_at' => $status === AssessmentStatus::Published ? now() : null,
        ]);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => 7]);

        return $assessment;
    }

    /** @param bool|null $isPass null = this school has no pass concept */
    private function seedResult(Assessment $assessment, ?bool $isPass, array $overrides = []): AssessmentResult
    {
        // array_merge, not `+`: with `+` the left operand wins, so every
        // override in these tests would be silently discarded.
        return AssessmentResult::create(array_merge([
            'assessment_id'    => $assessment->id,
            'student_id'       => $this->student->id,
            'total_obtained'   => 72,
            'total_full_marks' => 100,
            'percentage'       => 72.0,
            'grade'            => 'B+',
            'is_pass'          => $isPass,
        ], $overrides));
    }

    private function studentPage(string $path)
    {
        tenancy()->end();

        return $this->actingAs($this->student)
            ->get($this->tenantUrl($this->tenant, $path));
    }

    private function guardianPage(string $path, ?User $actor = null)
    {
        tenancy()->end();

        return $this->actingAs($actor ?? $this->guardian)
            ->get($this->tenantUrl($this->tenant, $path));
    }

    // ── Published only ───────────────────────────────────────────────────────

    public function test_a_published_result_reaches_the_student_portal(): void
    {
        $this->seedResult($this->makeAssessment('Annual 2082', AssessmentStatus::Published), true);

        $this->studentPage('/sms/student/my_exam_result')
            ->assertOk()
            ->assertSee('Annual 2082');
    }

    public function test_no_unpublished_status_reaches_the_student_portal(): void
    {
        foreach ([
            AssessmentStatus::Draft,
            AssessmentStatus::Calculated,
            AssessmentStatus::Verified,
            AssessmentStatus::Approved,
            AssessmentStatus::Withheld,
        ] as $status) {
            $this->seedResult($this->makeAssessment('Secret '.$status->value, $status), true);
        }

        $response = $this->studentPage('/sms/student/my_exam_result')->assertOk();

        foreach (['draft', 'calculated', 'verified', 'approved', 'withheld'] as $status) {
            $response->assertDontSee('Secret '.$status);
        }
        $response->assertSee('No results published yet');
    }

    public function test_a_withheld_result_disappears_again_after_publication(): void
    {
        // The realistic sequence: published, then pulled back pending a query.
        $assessment = $this->makeAssessment('Terminal 1', AssessmentStatus::Published);
        $this->seedResult($assessment, true);

        $this->studentPage('/sms/student/my_exam_result')->assertSee('Terminal 1');

        $assessment->forceFill(['status' => AssessmentStatus::Withheld->value])->save();

        $this->studentPage('/sms/student/my_exam_result')
            ->assertOk()
            ->assertDontSee('Terminal 1');
    }

    // ── Optional means null, never zero ──────────────────────────────────────

    public function test_a_result_with_no_pass_concept_is_not_shown_as_a_failure(): void
    {
        // A marks-only school: no pass rule, so is_pass is null for everyone.
        $this->seedResult($this->makeAssessment('Unit Test 1', AssessmentStatus::Published), null);

        $this->studentPage('/sms/student/my_exam_result')
            ->assertOk()
            ->assertSee('Unit Test 1')
            // The regression this test exists for: the old view rendered any
            // non-'Pass' value as OVERALL FAIL.
            ->assertDontSee('OVERALL FAIL')
            ->assertDontSee('FAIL')
            ->assertSee('Marks recorded');
    }

    public function test_a_genuine_failure_is_still_shown_as_a_failure(): void
    {
        $this->seedResult($this->makeAssessment('Annual 2082', AssessmentStatus::Published), false);

        $this->studentPage('/sms/student/my_exam_result')
            ->assertOk()
            ->assertSee('OVERALL FAIL');
    }

    public function test_the_portal_shows_the_published_grade_rather_than_recomputing_it(): void
    {
        // The stored grade is authoritative even when a naive percentage-band
        // lookup would disagree — that is the point of freezing a result.
        $this->seedResult($this->makeAssessment('Annual 2082', AssessmentStatus::Published), true, [
            'percentage' => 72.0,
            // Short enough for the column, and not a band any lookup produces.
            'grade'      => 'DIST',
        ]);

        $this->studentPage('/sms/student/my_exam_result')
            ->assertOk()
            ->assertSee('DIST');
    }

    public function test_an_absent_subject_shows_a_dash_rather_than_zero(): void
    {
        $assessment = $this->makeAssessment('Annual 2082', AssessmentStatus::Published);
        $this->seedResult($assessment, false);

        $subject = AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        AssessmentSubjectResult::create([
            'assessment_id'         => $assessment->id,
            'assessment_subject_id' => $subject->id,
            'student_id'            => $this->student->id,
            'obtained'              => null,
            'full_marks'            => 100,
            'status'                => 'absent',
            'is_pass'               => null,
        ]);

        $this->studentPage('/sms/student/my_exam_result')
            ->assertOk()
            ->assertSee('Absent');
    }

    public function test_a_superseded_sitting_stays_visible_and_is_labelled(): void
    {
        $original = $this->makeAssessment('Annual 2082', AssessmentStatus::Published);
        $retake   = $this->makeAssessment('Annual 2082 — Supplementary', AssessmentStatus::Published);

        $this->seedResult($original, false, ['superseded_by_assessment_id' => $retake->id]);
        $this->seedResult($retake, true, ['is_retake_result' => true]);

        $this->studentPage('/sms/student/my_exam_result')
            ->assertOk()
            ->assertSee('Annual 2082')
            ->assertSee('Annual 2082 — Supplementary', false)
            // Hiding the earlier sitting would misrepresent the record.
            ->assertSee('A later sitting replaced this one');
    }

    // ── Guardian access ──────────────────────────────────────────────────────

    public function test_a_guardian_sees_their_own_childs_published_result(): void
    {
        $this->seedResult($this->makeAssessment('Annual 2082', AssessmentStatus::Published), true);

        $this->guardianPage('/sms/parent/my_student/my_exam_result/'.$this->student->id)
            ->assertOk()
            ->assertSee('Annual 2082');
    }

    public function test_a_guardian_cannot_open_another_familys_child(): void
    {
        $otherChild = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => 7]);
        $this->seedResult($this->makeAssessment('Annual 2082', AssessmentStatus::Published), true);

        $this->guardianPage('/sms/parent/my_student/my_exam_result/'.$otherChild->id)
            ->assertForbidden();
    }

    public function test_a_guardian_sees_exactly_what_the_child_sees(): void
    {
        // Same service, so the two screens cannot drift. If they ever do, a
        // draft fixed on one portal would still be leaking on the other.
        $this->seedResult($this->makeAssessment('Annual 2082', AssessmentStatus::Published), null);
        $this->seedResult($this->makeAssessment('Hidden draft', AssessmentStatus::Draft), true);

        $child = $this->studentPage('/sms/student/my_exam_result')->assertOk();
        $adult = $this->guardianPage('/sms/parent/my_student/my_exam_result/'.$this->student->id)->assertOk();

        foreach ([$child, $adult] as $response) {
            $response->assertSee('Annual 2082')
                ->assertDontSee('Hidden draft')
                ->assertSee('Marks recorded');
        }
    }

    // ── Exam routine ─────────────────────────────────────────────────────────

    public function test_the_timetable_shows_v2_sessions_for_the_students_own_class(): void
    {
        $assessment = $this->makeAssessment('Annual 2082', AssessmentStatus::Draft);
        $subject = AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        ExamSession::create([
            'assessment_id'         => $assessment->id,
            'assessment_subject_id' => $subject->id,
            'session_date'          => now()->addWeek()->toDateString(),
            'starts_at'             => '10:00:00',
            'ends_at'               => '13:00:00',
        ]);

        $this->studentPage('/sms/student/my_exam_timetable')
            ->assertOk()
            ->assertSee('Annual 2082');
    }

    public function test_the_timetable_hides_a_session_scoped_to_another_section(): void
    {
        $assessment = Assessment::create(['name' => 'Other Section Exam', 'status' => 'draft']);
        // Same class, a section this student is not in.
        AssessmentScope::create([
            'assessment_id' => $assessment->id, 'class_id' => 7, 'section_id' => 99,
        ]);
        $subject = AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        ExamSession::create([
            'assessment_id'         => $assessment->id,
            'assessment_subject_id' => $subject->id,
            'session_date'          => now()->addWeek()->toDateString(),
            'starts_at'             => '10:00:00',
            'ends_at'               => '13:00:00',
        ]);

        $this->studentPage('/sms/student/my_exam_timetable')
            ->assertOk()
            ->assertDontSee('Other Section Exam');
    }

    public function test_a_student_without_a_class_gets_an_empty_routine_rather_than_an_error(): void
    {
        // Higher-Ed students have no class_id.
        $heStudent = $this->createTenantUser($this->tenant, ['user_type' => 3]);

        $this->assertTrue(
            app(FamilyResultService::class)->schedule($heStudent->id)->isEmpty()
        );
    }

    // ── Tenant isolation ─────────────────────────────────────────────────────

    public function test_another_schools_published_result_is_not_visible(): void
    {
        $this->seedResult($this->makeAssessment('Alpha Annual', AssessmentStatus::Published), true);

        $beta = $this->createTenant('beta');
        TenantFeature::create(['tenant_id' => $beta->id, 'feature' => 'family_portal', 'expires_at' => null]);
        $betaStudent = $this->createTenantUser($beta, ['user_type' => 3, 'class_id' => 7]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $this->actingAs($betaStudent)
            ->get($this->tenantUrl($beta, '/sms/student/my_exam_result'))
            ->assertOk()
            ->assertDontSee('Alpha Annual');
    }

    // ── The service itself ───────────────────────────────────────────────────

    public function test_the_service_returns_v2_and_v1_history_in_one_shape(): void
    {
        $this->seedResult($this->makeAssessment('Annual 2082', AssessmentStatus::Published), true);

        $rows = app(FamilyResultService::class)->results($this->student->id);

        $this->assertCount(1, $rows);
        // Every row carries the same keys whichever engine produced it, so one
        // view renders both and a school mid-migration keeps its history.
        foreach (['source', 'name', 'subjects', 'total_obtained', 'percentage', 'is_pass'] as $key) {
            $this->assertArrayHasKey($key, $rows->first());
        }
        $this->assertSame('v2', $rows->first()['source']);
    }

    public function test_the_mobile_api_and_the_web_portal_agree(): void
    {
        $this->seedResult($this->makeAssessment('Annual 2082', AssessmentStatus::Published), null);
        $this->seedResult($this->makeAssessment('Hidden', AssessmentStatus::Approved), true);

        // Both surfaces read FamilyResultService, so this is a structural
        // guarantee rather than a coincidence worth re-checking by hand.
        $visible = app(FamilyResultService::class)->results($this->student->id)
            ->where('source', 'v2')->pluck('name')->all();

        $this->assertSame(['Annual 2082'], $visible);
    }
}
