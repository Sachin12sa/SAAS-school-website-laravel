<?php

namespace Tests\Feature\Ai;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\Proactive\OverdueFeesNoticeRule;
use App\Services\AI\Proactive\ProactiveAgent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase 4 proactive autonomy: the agent scans a tenant and files AI action
 * drafts (system-initiated) for admin approval — never executing anything.
 */
class ProactiveAgentTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $student;
    private int $classId;
    private int $feeTypeId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $now     = now();
        $admin   = $this->createTenantUser($this->tenant, ['user_type' => 1]);
        $this->student = $this->createTenantUser($this->tenant, ['user_type' => 3]);

        $this->classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '5', 'status' => 0, 'is_delete' => 0,
            'created_by' => $admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->feeTypeId = DB::table('fee_types')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => 'Tuition', 'amount' => 1000,
            'frequency' => 'monthly', 'status' => 1, 'is_delete' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function seedOverdueFees(int $count): void
    {
        $now = now();
        for ($i = 0; $i < $count; $i++) {
            DB::table('student_fees')->insert([
                'tenant_id' => $this->tenant->id, 'student_id' => $this->student->id,
                'class_id' => $this->classId, 'fee_type_id' => $this->feeTypeId,
                'amount' => 1000, 'final_amount' => 1000, 'paid_amount' => 0,
                'status' => 'pending', 'due_date' => $now->copy()->subDays(10)->toDateString(),
                'is_delete' => 0, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    private function agent(): ProactiveAgent
    {
        return app(ProactiveAgent::class);
    }

    public function test_files_a_draft_when_overdue_fees_exceed_threshold(): void
    {
        $this->seedOverdueFees(5);

        $filed = $this->agent()->scan([new OverdueFeesNoticeRule()]);

        $this->assertSame(1, $filed);
        $this->assertDatabaseHas('ai_action_drafts', [
            'tenant_id'    => $this->tenant->id,
            'tool'         => 'post_notice',
            'status'       => 'pending',
            'requested_by' => null, // system-initiated
        ]);
        $this->assertDatabaseHas('ai_action_logs', ['tool' => 'post_notice', 'status' => 'proposed']);
        // Proposed only — nothing was posted.
        $this->assertDatabaseMissing('notice_boards', ['title' => 'Fee Payment Reminder']);
    }

    public function test_no_draft_below_threshold(): void
    {
        $this->seedOverdueFees(2);

        $filed = $this->agent()->scan([new OverdueFeesNoticeRule()]);

        $this->assertSame(0, $filed);
        $this->assertDatabaseMissing('ai_action_drafts', ['tool' => 'post_notice']);
    }

    public function test_does_not_file_a_duplicate_on_a_second_scan(): void
    {
        $this->seedOverdueFees(5);

        $this->assertSame(1, $this->agent()->scan([new OverdueFeesNoticeRule()]));
        $this->assertSame(0, $this->agent()->scan([new OverdueFeesNoticeRule()])); // deduped

        $this->assertSame(1, DB::table('ai_action_drafts')->where('status', 'pending')->count());
    }

    public function test_command_files_drafts_for_a_tenant(): void
    {
        $this->seedOverdueFees(5);
        tenancy()->end(); // the command manages its own tenant context

        $this->artisan('ai:proactive-scan', ['--tenant' => $this->tenant->id])
            ->assertExitCode(0);

        $this->assertDatabaseHas('ai_action_drafts', [
            'tenant_id' => $this->tenant->id,
            'tool'      => 'post_notice',
            'status'    => 'pending',
        ]);
    }
}
