<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentScope;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\ExamSession;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\SchoolAlertNotification;
use App\Services\AI\Insights\ExamInsightData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The family-facing seam: mobile API, routine notify, AI insight.
 *
 * THE invariant: nothing reaches a family before Publish. Every non-published
 * status must be invisible through the API, no matter what is stored.
 */
class AssessmentFamilySeamTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->student = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'section_id' => 1, 'roll_number' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function api(string $path)
    {
        Sanctum::actingAs($this->student);

        return $this->getJson(
            'http://alpha.'.$this->centralDomain().'/api/v1/'.ltrim($path, '/')
        );
    }

    private function makeResult(AssessmentStatus $status, float $pct = 80.0): Assessment
    {
        $assessment = Assessment::create(['name' => 'Terminal '.$status->value, 'status' => $status->value]);
        AssessmentResult::create([
            'assessment_id' => $assessment->id, 'student_id' => $this->student->id,
            'percentage' => $pct, 'total_obtained' => $pct, 'total_full_marks' => 100,
            'grade' => 'A', 'is_pass' => true, 'class_id' => 7,
        ]);

        return $assessment;
    }

    // ── THE invariant ───────────────────────────────────────────────────────

    public function test_only_published_results_reach_the_family(): void
    {
        foreach ([AssessmentStatus::Draft, AssessmentStatus::Calculated,
                  AssessmentStatus::Verified, AssessmentStatus::Approved,
                  AssessmentStatus::Withheld] as $status) {
            $this->makeResult($status);
        }
        $published = $this->makeResult(AssessmentStatus::Published, 91.0);

        $response = $this->api('assessments/results')->assertOk();
        $results  = $response->json('data.results');

        $this->assertCount(1, $results, 'five stored results exist; exactly one is published');
        $this->assertSame($published->id, $results[0]['assessment_id']);
        $this->assertEquals(91.0, $results[0]['percentage']);
    }

    public function test_withholding_a_published_assessment_hides_it_again(): void
    {
        $assessment = $this->makeResult(AssessmentStatus::Published);
        $this->assertCount(1, $this->api('assessments/results')->json('data.results'));

        $assessment->update(['status' => AssessmentStatus::Withheld->value]);

        $this->assertCount(0, $this->api('assessments/results')->json('data.results'),
            'withheld means gone from the family surface, immediately');
    }

    public function test_a_student_cannot_read_another_students_results(): void
    {
        $other = $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => 2,
        ]);
        $assessment = Assessment::create(['name' => 'T', 'status' => AssessmentStatus::Published->value]);
        AssessmentResult::create([
            'assessment_id' => $assessment->id, 'student_id' => $other->id,
            'percentage' => 50, 'total_obtained' => 50, 'total_full_marks' => 100,
        ]);

        $this->api('assessments/results?student_id='.$other->id)
            ->assertStatus(403);
    }

    public function test_null_gpa_and_pass_survive_the_json_boundary(): void
    {
        $assessment = Assessment::create(['name' => 'Marks only', 'status' => AssessmentStatus::Published->value]);
        AssessmentResult::create([
            'assessment_id' => $assessment->id, 'student_id' => $this->student->id,
            'percentage' => 70, 'total_obtained' => 70, 'total_full_marks' => 100,
            'gpa' => null, 'is_pass' => null,
        ]);

        $row = $this->api('assessments/results')->json('data.results.0');

        $this->assertNull($row['gpa'], '"no GPA configured" must not become 0');
        $this->assertNull($row['is_pass'], '"no pass concept" must not become false');
    }

    // ── Schedule endpoint ───────────────────────────────────────────────────

    public function test_the_schedule_shows_only_sessions_for_the_students_cohort(): void
    {
        $mine = Assessment::create(['name' => 'Mine']);
        AssessmentScope::create(['assessment_id' => $mine->id, 'class_id' => 7]);
        $mineSubject = AssessmentSubject::create([
            'assessment_id' => $mine->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        ExamSession::create([
            'assessment_id' => $mine->id, 'assessment_subject_id' => $mineSubject->id,
            'session_date' => now()->addDays(3)->toDateString(),
            'starts_at' => '10:00:00', 'ends_at' => '13:00:00',
        ]);

        $others = Assessment::create(['name' => 'Another class']);
        AssessmentScope::create(['assessment_id' => $others->id, 'class_id' => 8]);
        $otherSubject = AssessmentSubject::create([
            'assessment_id' => $others->id, 'subject_id' => 2, 'full_marks' => 100,
        ]);
        ExamSession::create([
            'assessment_id' => $others->id, 'assessment_subject_id' => $otherSubject->id,
            'session_date' => now()->addDays(3)->toDateString(),
            'starts_at' => '10:00:00', 'ends_at' => '13:00:00',
        ]);

        $sessions = $this->api('assessments/schedule')->assertOk()->json('data.sessions');

        $this->assertCount(1, $sessions, 'only the session covering class 7');
        $this->assertSame('Mine', $sessions[0]['assessment']);
    }

    public function test_past_sessions_are_not_listed(): void
    {
        $mine = Assessment::create(['name' => 'Past']);
        AssessmentScope::create(['assessment_id' => $mine->id, 'class_id' => 7]);
        $subject = AssessmentSubject::create([
            'assessment_id' => $mine->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        ExamSession::create([
            'assessment_id' => $mine->id, 'assessment_subject_id' => $subject->id,
            'session_date' => now()->subDay()->toDateString(),
            'starts_at' => '10:00:00', 'ends_at' => '13:00:00',
        ]);

        $this->assertCount(0, $this->api('assessments/schedule')->json('data.sessions'));
    }

    // ── Notify ──────────────────────────────────────────────────────────────

    public function test_notifying_the_routine_reaches_the_cohort(): void
    {
        Notification::fake();

        $admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $assessment = Assessment::create(['name' => 'First Terminal']);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => 7]);
        $subject = AssessmentSubject::create([
            'assessment_id' => $assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        ExamSession::create([
            'assessment_id' => $assessment->id, 'assessment_subject_id' => $subject->id,
            'session_date' => now()->addDays(3)->toDateString(),
            'starts_at' => '10:00:00', 'ends_at' => '13:00:00',
        ]);

        $this->actingAs($admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/schedule/notify'))
            ->assertSessionHas('success');

        Notification::assertSentTo($this->student, SchoolAlertNotification::class);
    }

    public function test_notify_refuses_when_nothing_is_scheduled(): void
    {
        $admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $assessment = Assessment::create(['name' => 'Empty']);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => 7]);

        $this->actingAs($admin)
            ->post($this->tenantUrl($this->tenant, 'admin/assessment/'.$assessment->id.'/schedule/notify'))
            ->assertSessionHas('error');
    }

    // ── AI insight re-point ─────────────────────────────────────────────────

    public function test_ai_insight_prefers_v2_results_when_they_exist(): void
    {
        $this->makeResult(AssessmentStatus::Published, 85.0);

        $data = ExamInsightData::collect();

        $this->assertTrue($data['has_data']);
        $this->assertSame('Terminal published', $data['exam_name'], 'the V2 assessment is the source');
        $this->assertSame(1, $data['total_students']);
        $this->assertEquals(85.0, $data['average_score']);
        $this->assertEquals(100.0, $data['pass_rate'], 'real pass judgements, not the 40% heuristic');
    }

    public function test_ai_insight_reports_no_data_when_neither_engine_has_results(): void
    {
        $this->assertFalse(ExamInsightData::collect()['has_data']);
    }
}
