<?php

namespace Tests\Feature\Student;

use App\Models\ExamScheduleModel;
use App\Models\HomeworkModel;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The student portal must work for Higher-Ed students, who have NO class_id.
 * Previously the dashboard 500'd: HomeworkModel::getRecordStudent(int $class_id)
 * was called with null.
 */
class StudentPortalHigherEdTest extends TestCase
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
        // A Higher-Ed / class-less student (no class_id).
        $this->student = $this->createTenantUser($this->tenant, ['user_type' => 3]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_class_based_queries_are_null_safe_for_students_without_a_class(): void
    {
        // No TypeError, and sensible empty results.
        $homework = HomeworkModel::getRecordStudent(null, $this->student->id);
        $this->assertSame(0, $homework->total());

        $this->assertTrue(ExamScheduleModel::getExamTimetableDashboard(null)->isEmpty());
    }

    public function test_dashboard_renders_for_a_student_without_a_class(): void
    {
        TenantFeature::create([
            'tenant_id' => $this->tenant->id, 'feature' => 'family_portal', 'expires_at' => null,
        ]);
        tenancy()->end();

        $this->actingAs($this->student)
            ->get($this->tenantUrl($this->tenant, '/sms/student/dashboard'))
            ->assertOk();
    }
}
