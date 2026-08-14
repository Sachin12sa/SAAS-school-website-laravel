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

    /** The Examination items, in the order the plan puts them. */
    private const V2_ITEMS = [
        'admin/assessment/dashboard',
        'admin/assessment',
        'admin/assessment/marks',
        // Scheduling earned its own item: building a routine is a distinct job,
        // not an assessment type, so this does not breach the "types never add
        // nav items" rule.
        'admin/assessment/schedule',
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
    ];

    /**
     * CAS screens, which have MOVED rather than been retired.
     *
     * They are absorbed into the engine as the Evaluation type — reachable from
     * the item whose job they do (entry and remedial from Marks & Evaluation,
     * the CDC annexes from Reports, curriculum and format from Setup) — and the
     * old admin/cas/* URLs redirect. Nothing was taken away.
     */
    private const CAS_SCREENS = [
        'admin/assessment/evaluation/curriculum',
        'admin/assessment/evaluation/assess',
        'admin/assessment/evaluation/remedial',
        'admin/assessment/evaluation/report/unit-sheet',
        'admin/assessment/evaluation/report/progress',
        'admin/assessment/evaluation/settings',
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
            'Dashboard', 'Assessments', 'Marks &amp; Evaluation', 'Schedule',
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

    /**
     * Absorbing CAS made it invisible: it had no nav entry at all, and a school
     * simply could not find it. Reachable-from-a-hub is not the same as
     * findable, and a feature nobody can find is not shipped.
     */
    public function test_every_cas_screen_is_visible_in_the_sidebar(): void
    {
        // CAS keeps its own "CAS Assessment" section in Exam Master, where
        // schools already know to look. Folding it into the V2 items was an
        // architectural preference that made a working feature hard to find.
        $html = $this->sidebar($this->admin);

        foreach (self::CAS_SCREENS as $path) {
            $this->assertStringContainsString(
                $this->tenantUrl($this->tenant, $path).'"',
                $html,
                "CAS screen is not findable in the sidebar: {$path}"
            );
        }
    }

    public function test_both_sidebars_render_from_the_same_source(): void
    {
        // The two sidebars used to keep hand-maintained copies of this menu and
        // drifted twice — an item added to admin only, a section removed from
        // one and not the other. One partial now feeds both, so a staff user
        // must see exactly the same item URLs an admin does (minus Setup,
        // which is admin-gated).
        $coordinator = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams', 'result'],
        ]);

        $staff = $this->sidebar($coordinator);

        foreach (array_diff(self::V2_ITEMS, ['admin/assessment/setup']) as $path) {
            $this->assertStringContainsString(
                $this->tenantUrl($this->tenant, $path).'"',
                $staff,
                "The staff sidebar drifted from the admin one: {$path}"
            );
        }
    }

    public function test_the_cas_screens_are_reachable_through_the_engine(): void
    {
        // CAS left the Legacy menu because it is now an assessment TYPE. It must
        // still be reachable — from the items whose job it does.
        $marks = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/marks'))
            ->assertOk()->getContent();
        $reports = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/reports'))
            ->assertOk()->getContent();
        $setup = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/setup'))
            ->assertOk()->getContent();

        foreach (['assess', 'remedial'] as $screen) {
            $this->assertStringContainsString(
                $this->tenantUrl($this->tenant, 'admin/assessment/evaluation/'.$screen).'"',
                $marks,
                "Marks & Evaluation should reach the evaluation {$screen} screen"
            );
        }
        foreach (['report/unit-sheet', 'report/progress'] as $screen) {
            $this->assertStringContainsString(
                $this->tenantUrl($this->tenant, 'admin/assessment/evaluation/'.$screen).'"',
                $reports,
                "Reports should reach the CDC {$screen}"
            );
        }
        foreach (['curriculum', 'settings'] as $screen) {
            $this->assertStringContainsString(
                $this->tenantUrl($this->tenant, 'admin/assessment/evaluation/'.$screen).'"',
                $setup,
                "Setup should reach the evaluation {$screen}"
            );
        }
    }

    public function test_every_cas_screen_still_opens(): void
    {
        foreach (self::CAS_SCREENS as $path) {
            $this->actingAs($this->admin)
                ->get($this->tenantUrl($this->tenant, $path))
                ->assertOk();
        }
    }

    public function test_the_old_cas_urls_redirect_rather_than_breaking(): void
    {
        // Bookmarks and muscle memory survive the move.
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/cas/assess'))
            ->assertRedirect('/admin/assessment/evaluation/assess');
    }

    public function test_cas_keeps_its_own_sidebar_section(): void
    {
        // Deliberately the opposite of what increment 25 asserted. The engine
        // still treats CAS as an assessment type — that is the part that
        // matters — but the MENU follows what schools expect, not the model.
        $this->assertStringContainsString('CAS Assessment', $this->sidebar($this->admin));
    }

    /**
     * The two failures this programme has already had, pinned by name.
     *
     * 1. Absorbing CAS left it with no nav presence, so it was unfindable.
     * 2. Giving a group's parent a real href made clicking it NAVIGATE instead
     *    of expanding, so its children were in the DOM and unreachable — which
     *    looks identical to never having added them.
     */
    public function test_every_group_expands_rather_than_navigating(): void
    {
        $html = $this->sidebar($this->admin);

        // A group parent carries the chevron. Its hub URL must appear as a
        // CHILD link, never as the parent's own href.
        foreach ([
            'admin/assessment/marks',
            'admin/assessment/reports',
            'admin/assessment/setup',
            'admin/assessment',
        ] as $hub) {
            $url = $this->tenantUrl($this->tenant, $hub);

            $this->assertStringContainsString($url.'"', $html, "Hub not reachable: {$hub}");
            $this->assertStringNotContainsString(
                '<a href="'.$url.'" class="nav-link',
                $html,
                "The {$hub} group's parent must be href=\"#\" so it expands"
            );
        }
    }

    public function test_cas_is_named_in_the_groups_whose_job_it_does(): void
    {
        // Not merely present as a URL somewhere — NAMED, so a school can find it
        // by reading the menu.
        $html = $this->sidebar($this->admin);

        foreach ([
            'CAS / Evaluation entry',
            'Remedial worklist',
            'Unit records (Annex 3)',
            'Progress reports (Annex 4)',
            'Evaluation curriculum',
            'CAS format',
        ] as $label) {
            $this->assertStringContainsString($label, $html, "CAS sub-item not named in the sidebar: {$label}");
        }
    }

    public function test_no_nav_item_points_at_a_screen_that_needs_an_assessment_first(): void
    {
        // A nav item that leads to "which assessment?" is worse than no nav
        // item. Every link in the Examination menu must be a real standalone
        // screen, so none of them may contain an assessment id.
        $html = $this->sidebar($this->admin);

        preg_match_all('#href="([^"]*/admin/assessment[^"]*)"#', $html, $matches);

        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $href) {
            $path = parse_url($href, PHP_URL_PATH) ?? '';
            $this->assertDoesNotMatchRegularExpression(
                '#/admin/assessment/\d+#',
                $path,
                "Nav links to a per-assessment screen: {$href}"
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

        // And the staff legacy section survived the restructure too. CAS is no
        // longer in it — it moved into the engine, and is asserted separately.
        $this->assertStringContainsString('Exam Master (Legacy)', $html);
        $this->assertStringContainsString(
            $this->tenantUrl($this->tenant, 'admin/examination/marks_register').'"',
            $html,
            'A V1 screen was dropped from the staff sidebar'
        );
    }

    public function test_setup_is_hidden_from_staff_who_may_not_change_school_policy(): void
    {
        $coordinator = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'teacher', 'permissions' => ['exams', 'result'],
        ]);

        $html = $this->sidebar($coordinator);

        $this->assertStringNotContainsString(
            $this->tenantUrl($this->tenant, 'admin/assessment/setup').'"',
            $html,
            'Setup changes school-wide academic policy and must not appear for non-admins.'
        );

    }
}
