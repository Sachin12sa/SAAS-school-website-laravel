<?php

namespace Tests\Feature\Ai;

use App\Models\ExamModel;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\Proactive\ChronicAbsenceRule;
use App\Services\AI\Proactive\ProactiveAgent;
use App\Services\AI\Tools\AiToolRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * (b) Wider toolset + a second proactive rule:
 *   - GetUpcomingExamsTool: lists only future, published exams.
 *   - ChronicAbsenceRule: proposes a follow-up notice when enough students are
 *     frequently absent.
 */
class MoreToolsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private int $classId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->admin  = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        $this->classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '5', 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function makeExam(string $name, string $start, int $publish): void
    {
        ExamModel::create([
            'name'           => $name,
            'start_date'     => $start,
            'end_date'       => $start,
            'is_publish'     => $publish,
            'is_delete'      => 0,
            'scope_type'     => 'k12',
            'exam_category'  => 'terminal',
            'exam_type'      => 'terminal',
            'grading_system' => 'neb_marks_grade',
        ]);
    }

    public function test_upcoming_exams_tool_lists_only_future_published_exams(): void
    {
        $this->makeExam('Future Final',   now()->addDays(10)->toDateString(), 1);
        $this->makeExam('Past Terminal',  now()->subDays(10)->toDateString(), 1);
        $this->makeExam('Unpublished',    now()->addDays(5)->toDateString(),  0);

        // Any authenticated user may read the schedule.
        $student = $this->createTenantUser($this->tenant, ['user_type' => 3]);
        $out = app(AiToolRegistry::class)->run('get_upcoming_exams', [], $student);

        $this->assertTrue($out['ok']);
        $names = array_column($out['result']['exams'], 'name');
        $this->assertContains('Future Final', $names);
        $this->assertNotContains('Past Terminal', $names);
        $this->assertNotContains('Unpublished', $names);
    }

    private function seedChronicAbsentees(int $students): void
    {
        $now = now();
        for ($s = 0; $s < $students; $s++) {
            $student = $this->createTenantUser($this->tenant, ['user_type' => 3]);
            for ($d = 0; $d < 3; $d++) { // 3 absences on distinct recent days
                DB::table('student_attendances')->insert([
                    'tenant_id' => $this->tenant->id, 'student_id' => $student->id,
                    'class_id' => $this->classId, 'attendance_type' => 2,
                    'attendance_date' => $now->copy()->subDays($d)->toDateString(),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function test_chronic_absence_rule_fires_above_threshold(): void
    {
        $this->seedChronicAbsentees(3);

        $filed = app(ProactiveAgent::class)->scan([new ChronicAbsenceRule()]);

        $this->assertSame(1, $filed);
        $this->assertDatabaseHas('ai_action_drafts', ['tool' => 'post_notice', 'status' => 'pending']);
    }

    public function test_chronic_absence_rule_is_silent_below_threshold(): void
    {
        $this->seedChronicAbsentees(2);

        $this->assertSame(0, app(ProactiveAgent::class)->scan([new ChronicAbsenceRule()]));
        $this->assertDatabaseMissing('ai_action_drafts', ['tool' => 'post_notice']);
    }

    public function test_class_timetable_tool_returns_the_class_periods(): void
    {
        $now     = now();
        $student = $this->createTenantUser($this->tenant, ['user_type' => 3, 'class_id' => $this->classId]);

        $subjectId = DB::table('subjects')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Mathematics',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        // weeks is a globally-seeded lookup — use an existing day, don't insert.
        $week   = DB::table('weeks')->orderBy('sort_order')->first();
        $weekId = $week->id;
        DB::table('class_subject_timetables')->insert([
            'tenant_id' => $this->tenant->id, 'class_id' => $this->classId,
            'subject_id' => $subjectId, 'week_id' => $weekId,
            'start_time' => '10:00', 'end_time' => '10:45', 'is_break' => 0, 'is_delete' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // Student → their own class timetable (class_id arg ignored).
        $out = app(AiToolRegistry::class)->run('get_class_timetable', [], $student);

        $this->assertTrue($out['ok']);
        $this->assertCount(1, $out['result']['periods']);
        $this->assertSame('Mathematics', $out['result']['periods'][0]['subject']);
        $this->assertSame($week->name, $out['result']['periods'][0]['day']);
    }
}
