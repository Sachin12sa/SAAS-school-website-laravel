<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Authorization for the Assessment Engine.
 *
 * Two things are proved here, because permission checks alone are not enough:
 *
 *  - **Separation of duties** — entering marks, verifying, approving and
 *    publishing are distinct rights. A teacher who may enter marks must not be
 *    able to release them to parents.
 *  - **Permission AND state** — holding the right does not let anyone act out
 *    of order. Approval before verification is refused even for an admin.
 */
class AssessmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function admin(): User
    {
        return $this->createTenantUser($this->tenant, ['user_type' => 1]);
    }

    private function principal(): User
    {
        return $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'principal',
        ]);
    }

    private function teacher(): User
    {
        return $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher',
        ]);
    }

    /**
     * A teacher who genuinely holds every exam permission a school would grant.
     * This is the meaningful separation-of-duties subject: blocking a teacher
     * with no permissions proves nothing.
     */
    private function privilegedTeacher(): User
    {
        return $this->createTenantUser($this->tenant, [
            'user_type'   => 2,
            'staff_role'  => 'teacher',
            // Only keys in App\Support\PermissionList are ever effective —
            // anything else is filtered out by inherited/personalPermissions().
            'permissions' => ['exams', 'result'],
        ]);
    }

    private function assessment(AssessmentStatus $status = AssessmentStatus::Draft): Assessment
    {
        return Assessment::create([
            'name'   => 'First Terminal',
            'status' => $status->value,
        ]);
    }

    // ── Separation of duties ────────────────────────────────────────────────

    public function test_a_teacher_cannot_approve_or_publish_results(): void
    {
        $teacher = $this->teacher();
        $ready   = $this->assessment(AssessmentStatus::Verified);

        $this->assertFalse(
            Gate::forUser($teacher)->allows('approve', $ready),
            'a teacher must not approve results'
        );

        $approved = $this->assessment(AssessmentStatus::Approved);
        $this->assertFalse(
            Gate::forUser($teacher)->allows('publish', $approved),
            'a teacher must not release results to parents'
        );
    }

    public function test_a_teacher_with_full_exam_permissions_still_cannot_release_results(): void
    {
        $teacher = $this->privilegedTeacher();

        // Sanity: this teacher really does hold the exam rights.
        $this->assertTrue($teacher->canAccess('exams'));
        $this->assertTrue($teacher->canAccess('result'));
        $this->assertTrue(
            Gate::forUser($teacher)->allows('enterMarks', $this->assessment()),
            'the permissions are genuinely in effect'
        );

        // …and still cannot make release decisions.
        $this->assertFalse(
            Gate::forUser($teacher)->allows('approve', $this->assessment(AssessmentStatus::Verified)),
            'approval is an authority decision, not an exam-permission one'
        );
        $this->assertFalse(
            Gate::forUser($teacher)->allows('publish', $this->assessment(AssessmentStatus::Approved))
        );
        $this->assertFalse(
            Gate::forUser($teacher)->allows('correct', $this->assessment(AssessmentStatus::Published))
        );
        $this->assertFalse(
            Gate::forUser($teacher)->allows('manage-assessment-configuration'),
            'grading policy stays with the admin'
        );
    }

    public function test_a_teacher_cannot_correct_a_published_result(): void
    {
        $published = $this->assessment(AssessmentStatus::Published);

        $this->assertFalse(
            Gate::forUser($this->teacher())->allows('correct', $published),
            'correction after publication is the most sensitive action in the module'
        );
    }

    public function test_a_principal_may_approve_and_publish(): void
    {
        $principal = $this->principal();

        $this->assertTrue(
            Gate::forUser($principal)->allows('approve', $this->assessment(AssessmentStatus::Verified))
        );
        $this->assertTrue(
            Gate::forUser($principal)->allows('publish', $this->assessment(AssessmentStatus::Approved))
        );
    }

    public function test_only_an_admin_may_manage_grading_and_rule_configuration(): void
    {
        $this->assertTrue(Gate::forUser($this->admin())->allows('manage-assessment-configuration'));
        $this->assertFalse(
            Gate::forUser($this->teacher())->allows('manage-assessment-configuration'),
            'grading policy is school-wide, not a teacher setting'
        );
    }

    // ── Permission AND state ────────────────────────────────────────────────

    public function test_an_admin_cannot_approve_before_verification(): void
    {
        $admin = $this->admin();

        $this->assertFalse(
            Gate::forUser($admin)->allows('approve', $this->assessment(AssessmentStatus::Draft)),
            'holding the right must not permit acting out of order'
        );
        $this->assertFalse(
            Gate::forUser($admin)->allows('approve', $this->assessment(AssessmentStatus::Calculated))
        );
        $this->assertTrue(
            Gate::forUser($admin)->allows('approve', $this->assessment(AssessmentStatus::Verified))
        );
    }

    public function test_an_admin_cannot_publish_before_approval(): void
    {
        $admin = $this->admin();

        $this->assertFalse(
            Gate::forUser($admin)->allows('publish', $this->assessment(AssessmentStatus::Verified))
        );
        $this->assertTrue(
            Gate::forUser($admin)->allows('publish', $this->assessment(AssessmentStatus::Approved))
        );
    }

    public function test_marks_cannot_be_entered_once_results_are_verified(): void
    {
        $admin = $this->admin();

        $this->assertTrue(
            Gate::forUser($admin)->allows('enterMarks', $this->assessment(AssessmentStatus::Draft))
        );
        $this->assertFalse(
            Gate::forUser($admin)->allows('enterMarks', $this->assessment(AssessmentStatus::Verified)),
            'entry must freeze once a reviewer has signed off'
        );
        $this->assertFalse(
            Gate::forUser($admin)->allows('enterMarks', $this->assessment(AssessmentStatus::Published))
        );
    }

    public function test_setup_cannot_be_changed_after_verification(): void
    {
        $admin = $this->admin();

        $this->assertTrue(
            Gate::forUser($admin)->allows('update', $this->assessment(AssessmentStatus::Draft))
        );
        $this->assertFalse(
            Gate::forUser($admin)->allows('update', $this->assessment(AssessmentStatus::Approved)),
            'changing subjects or mark schemes would invalidate signed-off entries'
        );
    }

    public function test_a_published_assessment_cannot_be_deleted_even_by_an_admin(): void
    {
        $this->assertFalse(
            Gate::forUser($this->admin())->allows('delete', $this->assessment(AssessmentStatus::Published))
        );
        $this->assertTrue(
            Gate::forUser($this->admin())->allows('delete', $this->assessment(AssessmentStatus::Draft))
        );
    }

    public function test_correction_is_only_available_once_published(): void
    {
        $admin = $this->admin();

        $this->assertFalse(
            Gate::forUser($admin)->allows('correct', $this->assessment(AssessmentStatus::Draft)),
            'before publication the normal edit path applies'
        );
        $this->assertTrue(
            Gate::forUser($admin)->allows('correct', $this->assessment(AssessmentStatus::Published))
        );
        $this->assertTrue(
            Gate::forUser($admin)->allows('correct', $this->assessment(AssessmentStatus::Withheld))
        );
    }
}
