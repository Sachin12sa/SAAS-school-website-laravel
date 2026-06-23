<?php

namespace Tests\Feature\Ai;

use App\Models\AiActionLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\Tools\AiToolRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase 1 AI action layer: the registry is the single authorize → execute →
 * audit chokepoint. These tests assert it enforces role authorization, never
 * lets a low-privilege role escalate via tool args, and writes an audit row for
 * every outcome.
 */
class AiToolRegistryTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $studentA;
    private User $studentB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->studentA = $this->createTenantUser($this->tenant, ['user_type' => 3, 'name' => 'Aarav']);
        $this->studentB = $this->createTenantUser($this->tenant, ['user_type' => 3, 'name' => 'Bishal']);

        $now   = now();
        $today = now()->toDateString();
        $admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        // class_id is an FK to classes; the unique key is (tenant, student, class,
        // date). Two real classes → one present + one absent row today, both
        // counted by the tool (present 1, absent 1, total 2).
        foreach ([['10', 1], ['11', 2]] as [$className, $type]) {
            $classId = DB::table('classes')->insertGetId([
                'tenant_id' => $this->tenant->id, 'name' => $className, 'status' => 0,
                'is_delete' => 0, 'created_by' => $admin->id, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('student_attendances')->insert([
                'tenant_id' => $this->tenant->id, 'student_id' => $this->studentA->id,
                'class_id' => $classId, 'attendance_date' => $today, 'attendance_type' => $type,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function registry(): AiToolRegistry
    {
        return app(AiToolRegistry::class);
    }

    public function test_student_gets_own_summary_and_it_is_audited(): void
    {
        $out = $this->registry()->run('get_student_attendance_summary', [], $this->studentA);

        $this->assertTrue($out['ok']);
        $this->assertSame(1, $out['result']['present']);
        $this->assertSame(1, $out['result']['absent']);
        $this->assertSame(2, $out['result']['total_days']);

        $this->assertDatabaseHas('ai_action_logs', [
            'tenant_id' => $this->tenant->id,
            'user_id'   => $this->studentA->id,
            'tool'      => 'get_student_attendance_summary',
            'status'    => 'success',
        ]);
    }

    public function test_student_cannot_escalate_via_student_id_arg(): void
    {
        // Student A passes Student B's id — the tool must ignore it and return
        // A's own data (students are hard-locked to themselves).
        $out = $this->registry()->run(
            'get_student_attendance_summary',
            ['student_id' => $this->studentB->id],
            $this->studentA
        );

        $this->assertTrue($out['ok']);
        $this->assertSame('Aarav', $out['result']['student']);
    }

    public function test_unauthorized_role_is_denied_and_logged_without_executing(): void
    {
        // A parent who does NOT own Student A must be denied.
        $stranger = $this->createTenantUser($this->tenant, ['user_type' => 4, 'name' => 'Stranger']);

        $out = $this->registry()->run(
            'get_student_attendance_summary',
            ['student_id' => $this->studentA->id],
            $stranger
        );

        $this->assertFalse($out['ok']);
        $this->assertArrayNotHasKey('result', $out);
        $this->assertDatabaseHas('ai_action_logs', [
            'user_id' => $stranger->id,
            'tool'    => 'get_student_attendance_summary',
            'status'  => 'denied',
        ]);
    }

    public function test_unknown_tool_is_rejected_and_logged(): void
    {
        $out = $this->registry()->run('drop_all_tables', [], $this->studentA);

        $this->assertFalse($out['ok']);
        $this->assertDatabaseHas('ai_action_logs', [
            'tool'   => 'drop_all_tables',
            'status' => 'unknown_tool',
        ]);
    }
}
