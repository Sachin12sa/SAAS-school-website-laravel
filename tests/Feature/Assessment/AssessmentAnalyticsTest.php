<?php

namespace Tests\Feature\Assessment;

use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentResult;
use App\Models\Assessment\AssessmentSubject;
use App\Models\Assessment\AssessmentSubjectResult;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Assessment\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The three ledgers on V2 tables.
 *
 * The service reads stored results and never recomputes — so these tests seed
 * stored truth and assert the ledgers report it faithfully, including the
 * conditional metrics: no pass rate without pass judgements, no fake zeros for
 * absences, and a failure list that names the subject.
 */
class AssessmentAnalyticsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private AnalyticsService $svc;
    private Assessment $assessment;
    private AssessmentSubject $maths;
    private AssessmentSubject $science;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->svc   = new AnalyticsService();

        $this->assessment = Assessment::create(['name' => 'First Terminal', 'status' => 'calculated']);
        $this->maths   = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 1, 'full_marks' => 100,
        ]);
        $this->science = AssessmentSubject::create([
            'assessment_id' => $this->assessment->id, 'subject_id' => 2, 'full_marks' => 100,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function student(int $roll): User
    {
        return $this->createTenantUser($this->tenant, [
            'user_type' => 3, 'class_id' => 7, 'roll_number' => $roll,
        ]);
    }

    /** Seed one student's stored results. */
    private function seedResult(User $student, ?float $pct, ?bool $pass, ?int $rank = null, array $subjects = []): AssessmentResult
    {
        foreach ($subjects as $subjectId => [$sPct, $sPass, $status]) {
            AssessmentSubjectResult::create([
                'assessment_id'         => $this->assessment->id,
                'assessment_subject_id' => $subjectId,
                'student_id'            => $student->id,
                'obtained'              => $sPct,
                'full_marks'            => 100,
                'percentage'            => $sPct,
                'grade'                 => $sPct !== null ? ($sPct >= 60 ? 'A' : 'C') : null,
                'is_pass'               => $sPass,
                'status'                => $status,
            ]);
        }

        return AssessmentResult::create([
            'assessment_id'   => $this->assessment->id,
            'student_id'      => $student->id,
            'class_id'        => 7,
            'total_obtained'  => $pct ?? 0,
            'total_full_marks'=> 100,
            'percentage'      => $pct,
            'grade'           => $pct !== null ? ($pct >= 60 ? 'A' : 'C') : null,
            'is_pass'         => $pass,
            'rank'            => $rank,
            'subjects_failed' => collect($subjects)->filter(fn ($s) => $s[1] === false)->count(),
            'subjects_absent' => collect($subjects)->filter(fn ($s) => $s[2] === 'absent')->count(),
        ]);
    }

    // ── Analysis ────────────────────────────────────────────────────────────

    public function test_the_failure_list_names_the_failed_subject(): void
    {
        $s1 = $this->student(1);
        $this->seedResult($s1, 55.0, false, 2, [
            $this->maths->id   => [70.0, true, 'entered'],
            $this->science->id => [30.0, false, 'entered'],
        ]);
        $this->seedResult($this->student(2), 80.0, true, 1, [
            $this->maths->id   => [80.0, true, 'entered'],
            $this->science->id => [80.0, true, 'entered'],
        ]);

        $analysis = $this->svc->analysis($this->assessment);

        $this->assertSame(1, $analysis['failures']->count());
        $failure = $analysis['failures']->first();
        $this->assertSame($s1->id, $failure['student']->id);
        $this->assertContains('Subject #2', $failure['subjects'], 'the failed subject is named');
        $this->assertNotContains('Subject #1', $failure['subjects']);
    }

    public function test_pass_rate_is_null_when_no_result_carries_a_judgement(): void
    {
        $this->seedResult($this->student(1), 80.0, null);
        $this->seedResult($this->student(2), 40.0, null);

        $analysis = $this->svc->analysis($this->assessment);

        $this->assertNull($analysis['pass_rate'], 'a marks-only school has no pass rate');
        $this->assertSame(0, $analysis['failures']->count());
        $this->assertSame(60.0, $analysis['average']);
    }

    public function test_the_average_excludes_absent_students_rather_than_counting_zero(): void
    {
        $this->seedResult($this->student(1), 80.0, true, 1);
        $absent = $this->student(2);
        $this->seedResult($absent, null, false, null, [
            $this->maths->id => [null, false, 'absent'],
        ]);

        $analysis = $this->svc->analysis($this->assessment);

        $this->assertSame(80.0, $analysis['average'], 'the absent student must not drag the average to 40');
        $this->assertSame(1, $analysis['absent']);
    }

    public function test_subject_stats_report_where_the_class_struggled(): void
    {
        $this->seedResult($this->student(1), 55.0, true, 1, [
            $this->maths->id   => [90.0, true, 'entered'],
            $this->science->id => [20.0, false, 'entered'],
        ]);
        $this->seedResult($this->student(2), 55.0, true, 2, [
            $this->maths->id   => [80.0, true, 'entered'],
            $this->science->id => [30.0, false, 'entered'],
        ]);

        $stats = $this->svc->analysis($this->assessment)['subjectStats']->keyBy('name');

        $this->assertSame(85.0, $stats['Subject #1']['average']);
        $this->assertSame(25.0, $stats['Subject #2']['average'], 'science is where the class struggled');
        $this->assertSame(0.0, (float) $stats['Subject #2']['pass_rate']);
    }

    // ── Comparative ─────────────────────────────────────────────────────────

    public function test_comparative_shows_movement_between_first_and_last(): void
    {
        $second = Assessment::create(['name' => 'Second Terminal', 'status' => 'calculated']);
        $s = $this->student(1);

        $this->seedResult($s, 60.0, true, null);
        AssessmentResult::create([
            'assessment_id' => $second->id, 'student_id' => $s->id,
            'percentage' => 75.0, 'total_obtained' => 75, 'total_full_marks' => 100, 'is_pass' => true,
        ]);

        $out = (new AnalyticsService())->comparative([$this->assessment->id, $second->id]);

        $this->assertSame(2, $out['assessments']->count());
        $row = $out['rows']->first();
        $this->assertSame(15.0, $row['delta'], 'moved from 60 to 75');
    }

    public function test_a_student_in_only_one_assessment_has_no_delta(): void
    {
        $second = Assessment::create(['name' => 'Second Terminal', 'status' => 'calculated']);
        $this->seedResult($this->student(1), 60.0, true);

        $out = (new AnalyticsService())->comparative([$this->assessment->id, $second->id]);

        $this->assertNull($out['rows']->first()['delta']);
    }

    // ── Detail ledger ───────────────────────────────────────────────────────

    public function test_the_detail_ledger_orders_by_rank_then_percentage(): void
    {
        $this->seedResult($this->student(3), 50.0, true, null);   // unranked → last
        $this->seedResult($this->student(1), 90.0, true, 1);
        $this->seedResult($this->student(2), 70.0, true, 2);

        $rows = $this->svc->detail($this->assessment)['rows'];

        $this->assertSame([1, 2, null], $rows->pluck('overall.rank')->all());
    }

    // ── HTTP ────────────────────────────────────────────────────────────────

    public function test_the_three_ledger_pages_render(): void
    {
        $this->seedResult($this->student(1), 80.0, true, 1, [
            $this->maths->id => [80.0, true, 'entered'],
        ]);

        $base = 'admin/assessment/'.$this->assessment->id;

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, $base.'/ledger'))
            ->assertOk()->assertSee('Detail Ledger');

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, $base.'/ledger/analysis'))
            ->assertOk()->assertSee('Result Analysis');

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/ledger/comparative?ids[]='.$this->assessment->id))
            ->assertOk()->assertSee('Comparative Ledger');
    }

    public function test_staff_without_exam_permission_cannot_open_the_ledgers(): void
    {
        $outsider = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'librarian', 'permissions' => [],
        ]);

        $response = $this->actingAs($outsider)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/'.$this->assessment->id.'/ledger'));

        $this->assertContains($response->status(), [403, 302]);
    }

    public function test_another_school_cannot_read_these_ledgers(): void
    {
        $this->seedResult($this->student(1), 80.0, true, 1);

        $beta      = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $response = $this->actingAs($betaAdmin)
            ->get($this->tenantUrl($beta, 'admin/assessment/'.$this->assessment->id.'/ledger'));

        $this->assertContains($response->status(), [403, 404, 302]);
    }
}
