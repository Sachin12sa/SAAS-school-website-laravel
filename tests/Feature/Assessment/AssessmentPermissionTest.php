<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The exam engine's decisions can be delegated without handing over the school.
 *
 * Verify, approve and publish were gated on user_type and staff_role alone —
 * "administrator or principal", full stop. A school that wanted its exam
 * coordinator to verify results had to make them an administrator of the whole
 * system: fees, staff records, everything. That is not a trade any school
 * should be asked to make, and in practice it means either the principal does
 * all the clicking or somebody gets far too much access.
 *
 * The permissions are ADDITIVE. An administrator still has everything and a
 * principal keeps exactly what they had, so granting these takes nothing from
 * anybody — it only lets that authority be shared.
 *
 * V1's Exam Master keys are untouched and still open the module, because staff
 * are carrying them today and the legacy screens still read them.
 */
class AssessmentPermissionTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;
    private Assessment $assessment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);

        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);

        DB::table('subjects')->insert([
            'id' => 1, 'tenant_id' => $this->tenant->id, 'name' => 'Science',
            'theory_full_marks' => 100, 'theory_pass_marks' => 40,
            'practical_full_marks' => 0, 'practical_pass_marks' => 0,
            'calculate_marks' => 1, 'status' => 0, 'is_delete' => 0,
            'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assessment = Assessment::create(['name' => 'First Terminal']);
        // Explicitly, because status is guarded — and the whole lifecycle is
        // built so a Draft cannot jump straight to Verified.
        $this->assessment->forceFill(['status' => AssessmentStatus::Calculated->value])->save();
        AssessmentScope::create(['assessment_id' => $this->assessment->id, 'class_id' => 7]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    /** @param array<int,string> $permissions */
    private function staff(array $permissions): User
    {
        return $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => $permissions,
        ]);
    }

    // ── Delegation works ─────────────────────────────────────────────────────

    public function test_verifying_can_be_delegated_without_making_someone_an_admin(): void
    {
        // The whole point. An exam coordinator verifies results; they do not
        // get the fees module with it.
        $coordinator = $this->staff(['assessment_view', 'assessment_verify']);

        $this->assertTrue($coordinator->can('verify', $this->assessment));

        // Approving is legal only from Verified — the permission is theirs, the
        // lifecycle still decides when it applies.
        $this->assessment->forceFill(['status' => AssessmentStatus::Verified->value])->save();
        $this->assertTrue($coordinator->can('approve', $this->assessment->fresh()));
    }

    public function test_publishing_is_a_separate_grant_from_verifying(): void
    {
        // Releasing results to families is the point of no easy return, so
        // "check the figures" and "send them out" are different jobs.
        $checker = $this->staff(['assessment_view', 'assessment_verify']);

        $this->assertTrue($checker->can('verify', $this->assessment));
        $this->assertFalse($checker->can('publish', $this->assessment));
    }

    public function test_reviewing_corrections_is_its_own_grant(): void
    {
        $reviewer = $this->staff(['assessment_view', 'assessment_correct']);

        $this->assertTrue($reviewer->can('reviewCorrection', $this->assessment));
        $this->assertFalse($reviewer->can('verify', $this->assessment));
    }

    public function test_setup_is_its_own_grant(): void
    {
        // Grading systems and result rules are school-wide academic policy, so
        // they are not bundled with entering marks.
        $keeper = $this->staff(['assessment_view', 'assessment_setup']);

        $this->assertTrue($keeper->can('manageConfiguration', Assessment::class));
        $this->assertFalse($this->staff(['assessment_marks'])->can('manageConfiguration', Assessment::class));
    }

    // ── Nobody loses anything ────────────────────────────────────────────────

    public function test_an_administrator_still_has_everything(): void
    {
        // Walked along the lifecycle, because each action is legal at a
        // different point and asserting them all at one status would be
        // testing the state machine rather than the permissions.
        // A list of pairs, not an enum-keyed map: PHP array keys are int|string
        // only, and an enum as a key is a TypeError. This project has now been
        // caught by that more than once.
        $steps = [
            [AssessmentStatus::Calculated, 'verify'],
            [AssessmentStatus::Verified,   'approve'],
            [AssessmentStatus::Approved,   'publish'],
            [AssessmentStatus::Published,  'withhold'],
        ];

        foreach ($steps as [$status, $action]) {
            $this->assessment->forceFill(['status' => $status->value])->save();
            $this->assertTrue($this->admin->can($action, $this->assessment->fresh()), "Admin lost {$action}");
        }

        $this->assertTrue($this->admin->can('reviewCorrection', $this->assessment));
    }

    public function test_a_principal_keeps_the_authority_they_had(): void
    {
        // Additive means additive: the staff_role route still works, so no
        // school has to go and re-tick boxes for people who already had this.
        $principal = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'principal', 'permissions' => ['exams'],
        ]);

        $this->assertTrue($principal->can('verify', $this->assessment));

        $this->assessment->forceFill(['status' => AssessmentStatus::Approved->value])->save();
        $this->assertTrue($principal->can('publish', $this->assessment->fresh()));
    }

    public function test_legacy_exam_master_permissions_still_open_the_module(): void
    {
        // Staff are carrying these today. Losing the module the day this ships
        // would be a worse bug than the one being fixed.
        $legacy = $this->staff(['exams']);

        $this->assertTrue($legacy->can('viewAny', Assessment::class));
    }

    public function test_a_marks_only_teacher_cannot_publish(): void
    {
        // The floor this whole scheme rests on: entering marks is not authority
        // over results.
        $teacher = $this->staff(['assessment_view', 'assessment_marks']);

        $this->assertFalse($teacher->can('verify', $this->assessment));
        $this->assertFalse($teacher->can('publish', $this->assessment));
        $this->assertFalse($teacher->can('reviewCorrection', $this->assessment));
        $this->assertFalse($teacher->can('manageConfiguration', Assessment::class));
    }

    public function test_someone_with_nothing_gets_nothing(): void
    {
        $nobody = $this->staff([]);

        $this->assertFalse($nobody->can('viewAny', Assessment::class));
        $this->assertFalse($nobody->can('verify', $this->assessment));
    }

    // ── The catalogue a school ticks ─────────────────────────────────────────

    public function test_both_engines_appear_in_the_permission_list(): void
    {
        $groups = \App\Support\PermissionList::groups();

        $this->assertArrayHasKey('Examination', $groups);
        $this->assertArrayHasKey('assessment_verify', $groups['Examination']);

        // V1's stay until Exam Master itself goes, clearly labelled meanwhile.
        $this->assertArrayHasKey('Examination (Legacy)', $groups);
        $this->assertArrayHasKey('exams', $groups['Examination (Legacy)']);
    }
}
