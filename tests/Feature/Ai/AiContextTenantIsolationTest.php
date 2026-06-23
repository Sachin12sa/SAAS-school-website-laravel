<?php

namespace Tests\Feature\Ai;

use App\Models\Tenant;
use App\Models\User;
use App\Services\AI\ShiksharaContextBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Cross-tenant isolation guard for the AI context builders.
 *
 * The role contexts use Eloquent (HasTenantScope), but a couple of raw
 * DB::table() aggregates bypass that scope and MUST filter tenant_id by hand.
 * This seeds two schools and asserts School A's admin AI context never mentions
 * School B's data (the per-class attendance breakdown).
 */
class AiContextTenantIsolationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    /** Seed a class with one present-today attendance row; returns the tenant's admin. */
    private function seedClassWithAttendance(Tenant $tenant, string $className): User
    {
        $now   = now();
        $today = now()->toDateString();

        $admin   = $this->createTenantUser($tenant, ['user_type' => 1]);
        $student = $this->createTenantUser($tenant, ['user_type' => 3]);

        $classId = DB::table('classes')->insertGetId([
            'tenant_id' => $tenant->id, 'name' => $className, 'status' => 0, 'is_delete' => 0,
            'created_by' => $admin->id, 'created_at' => $now, 'updated_at' => $now,
        ]);

        DB::table('student_attendances')->insert([
            'tenant_id' => $tenant->id, 'student_id' => $student->id, 'class_id' => $classId,
            'attendance_date' => $today, 'attendance_type' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return $admin;
    }

    public function test_admin_context_excludes_other_tenants_attendance(): void
    {
        $alpha = $this->createTenant('alpha');
        $beta  = $this->createTenant('beta');

        $adminA = $this->seedClassWithAttendance($alpha, 'AlphaWing');
        $this->seedClassWithAttendance($beta, 'BetaWing');

        tenancy()->initialize($alpha);
        $prompt = (new ShiksharaContextBuilder($adminA))->buildSystemPrompt();

        // School A's class appears; School B's must NOT leak into A's AI context.
        $this->assertStringContainsString('AlphaWing', $prompt);
        $this->assertStringNotContainsString('BetaWing', $prompt);
    }
}
