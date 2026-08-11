<?php

namespace Tests\Feature\Assessment;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * The examination navigation.
 *
 * The sidebar is the module's mental model, and it is the one thing in this
 * programme with no other test protecting it — a blade edit can silently drop a
 * link and nothing fails. So this pins three properties:
 *
 *   1. All seven V2 items are present, for the admin sidebar and the staff one.
 *   2. **Nothing has been retired.** The V1 screens and CAS are still linked,
 *      because CAS, report templates and the family portal have not migrated.
 *      A test that only checked the new items would let a premature retirement
 *      through unnoticed.
 *   3. Setup is admin-only, matching the gate its controller enforces.
 */
class AssessmentNavigationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    /** The seven items, in the order the plan puts them. */
    private const V2_ITEMS = [
        'admin/assessment/dashboard',
        'admin/assessment',
        'admin/assessment/marks',
        'admin/assessment/results',
        'admin/assessment/reports',
        'admin/assessment/analytics',
        'admin/assessment/setup',
    ];

    /** V1 screens that must still be reachable — nothing is retired yet. */
    private const V1_LINKS = [
        'admin/examination/exam_term',
        'admin/examination/exam_hall',
        'admin/examination/mark_distribution',
        'admin/examination/exam/list',
        'admin/examination/schedule_list',
        'admin/examination/exam_schedule',
        'admin/examination/marks_register',
        'admin/examination/generate_position',
        'admin/examination/grading-system',
        'admin/examination/ledger',
        'admin/report-card/print',
        'admin/cas/curriculum',
        'admin/cas/assess',
        'admin/cas/remedial',
        'admin/cas/report/unit-sheet',
        'admin/cas/report/progress',
        'admin/cas/settings',
    ];

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->admin = $this->createTenantUser($this->tenant, ['user_type' => 1]);
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    private function sidebar(User $user): string
    {
        return $this->actingAs($user)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/dashboard'))
            ->assertOk()
            ->getContent();
    }

    public function test_the_admin_sidebar_shows_all_seven_examination_items(): void
    {
        $html = $this->sidebar($this->admin);

        foreach (self::V2_ITEMS as $path) {
            $this->assertStringContainsString(
                $this->tenantUrl($this->tenant, $path).'"',
                $html,
                "The sidebar is missing the V2 item: {$path}"
            );
        }
    }

    public function test_the_admin_sidebar_labels_the_seven_items(): void
    {
        $html = $this->sidebar($this->admin);

        foreach ([
            'Dashboard', 'Assessments', 'Marks &amp; Evaluation',
            'Results', 'Reports', 'Analytics', 'Setup',
        ] as $label) {
            $this->assertStringContainsString($label, $html, "Missing nav label: {$label}");
        }
    }

    public function test_nothing_from_v1_has_been_retired(): void
    {
        $html = $this->sidebar($this->admin);

        foreach (self::V1_LINKS as $path) {
            $this->assertStringContainsString(
                $this->tenantUrl($this->tenant, $path).'"',
                $html,
                "A V1 screen was dropped from the sidebar before its replacement exists: {$path}"
            );
        }
    }

    public function test_the_legacy_section_is_labelled_as_legacy(): void
    {
        // The label is the honest signal that two engines are running side by
        // side. Without it a school cannot tell which screen is authoritative.
        $this->assertStringContainsString('Exam Master (Legacy)', $this->sidebar($this->admin));
    }

    public function test_staff_with_exam_permission_get_the_same_seven_items(): void
    {
        $coordinator = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams', 'result'],
        ]);

        $html = $this->sidebar($coordinator);

        // There are two sidebars in this layout — admin (user_type 1) and
        // staff. Pin that this really is the staff branch, otherwise the loop
        // below would pass by accidentally rendering the admin one and the
        // staff markup would go untested.
        $this->assertStringContainsString('<p>Examination <i', $html);
        $this->assertStringNotContainsString('nav-sec-title">Examination<', $html);

        // Setup is admin-only and asserted separately below.
        foreach (array_diff(self::V2_ITEMS, ['admin/assessment/setup']) as $path) {
            $this->assertStringContainsString(
                $this->tenantUrl($this->tenant, $path).'"',
                $html,
                "The staff sidebar is missing the V2 item: {$path}"
            );
        }

        // And the staff legacy section survived the restructure too.
        $this->assertStringContainsString('Exam Master (Legacy)', $html);
        foreach (['admin/examination/marks_register', 'admin/cas/assess'] as $path) {
            $this->assertStringContainsString(
                $this->tenantUrl($this->tenant, $path).'"',
                $html,
                "A V1 screen was dropped from the staff sidebar: {$path}"
            );
        }
    }

    public function test_setup_is_hidden_from_staff_who_may_not_change_school_policy(): void
    {
        $coordinator = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams', 'result'],
        ]);

        $this->assertStringNotContainsString(
            $this->tenantUrl($this->tenant, 'admin/assessment/setup').'"',
            $this->sidebar($coordinator),
            'Setup changes school-wide academic policy and must not appear for non-admins.'
        );
    }
}
