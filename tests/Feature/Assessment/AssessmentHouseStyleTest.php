<?php

namespace Tests\Feature\Assessment;

use App\Enums\AssessmentStatus;
use App\Models\Assessment\Assessment;
use App\Models\Assessment\AssessmentScope;
use App\Models\ExamTerm;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Phase A — the Examination module looks like the rest of the school system.
 *
 * V2 hand-rolled every screen: its own filter forms, its own headers, its own
 * empty states, and no export anywhere. That is why it read as a different
 * product. The system already had `<x-data-table>`, `<x-stat-card>`,
 * `<x-export-actions>` and a standard page header, used by Subjects, Library,
 * Attendance and the rest.
 *
 * These tests pin the consistency itself, because style is exactly the thing
 * that drifts silently — a later screen written by hand would break nothing and
 * fail nothing without them.
 */
class AssessmentHouseStyleTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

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

    private function make(array $overrides = []): Assessment
    {
        return Assessment::create(array_merge([
            'name' => 'First Terminal', 'status' => AssessmentStatus::Draft->value,
        ], $overrides));
    }

    // ── The list uses the house table ────────────────────────────────────────

    public function test_the_list_renders_the_house_data_table(): void
    {
        $this->make();

        $response = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment'))
            ->assertOk();

        // Signatures of <x-data-table>: the record-count strip, the filter card
        // and the Search/Reset pair every other list has.
        $response->assertSee('bi-list-ul', false);
        $response->assertSee('Filter assessments');
        $response->assertSee('Reset');
    }

    public function test_the_list_offers_an_export(): void
    {
        // No V2 screen could export anything, while every other list in the
        // school can.
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment'))
            ->assertOk()
            ->assertSee(route('admin.assessment.export'), false);
    }

    public function test_the_export_returns_the_filtered_set_not_everything(): void
    {
        // Handing back three years of assessments to someone who narrowed to
        // one term is the kind of surprise that ends up pasted into a report.
        $this->make(['name' => 'Keep me', 'status' => AssessmentStatus::Published->value]);
        $this->make(['name' => 'Filter me out', 'status' => AssessmentStatus::Draft->value]);

        $response = $this->actingAs($this->admin)->get(
            $this->tenantUrl($this->tenant, 'admin/assessment/export').'?status=published'
        )->assertOk();

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Keep me', $csv);
        $this->assertStringNotContainsString('Filter me out', $csv);
    }

    public function test_the_export_writes_dates_in_bikram_sambat(): void
    {
        // The figures a school pastes into a report should match the dates on
        // its own screens.
        $this->make(['name' => 'Dated', 'start_date' => '2026-06-15']);

        $csv = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/export'))
            ->assertOk()->streamedContent();

        $this->assertStringContainsString('Starts (B.S.)', $csv);
        $this->assertStringContainsString(bs_date('2026-06-15', 'd M Y'), $csv);
    }

    public function test_the_list_can_be_filtered_by_term(): void
    {
        $term = ExamTerm::create(['name' => 'First Terminal', 'status' => 1]);
        $this->make(['name' => 'In the term', 'exam_term_id' => $term->id]);
        $this->make(['name' => 'No term']);

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment').'?term='.$term->id)
            ->assertOk()
            ->assertSee('In the term')
            ->assertDontSee('No term');
    }

    public function test_the_list_shows_a_subject_count_per_row(): void
    {
        $assessment = $this->make();
        $classId = DB::table('classes')->insertGetId([
            'tenant_id' => $this->tenant->id, 'name' => '7', 'status' => 0, 'is_delete' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        AssessmentScope::create(['assessment_id' => $assessment->id, 'class_id' => $classId]);

        // withCount('subjects') must be loaded or the view fatals on a missing
        // attribute rather than showing a zero.
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment'))
            ->assertOk();
    }

    public function test_actions_are_a_dropdown_rather_than_a_row_of_buttons(): void
    {
        // An assessment has eight useful destinations; a row of buttons pushes
        // the table sideways on any real screen.
        $assessment = $this->make();

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment'))
            ->assertOk()
            ->assertSee('dropdown-toggle', false)
            ->assertSee(route('admin.assessment.schedule', $assessment->id), false)
            ->assertSee(route('admin.assessment.report-card', $assessment->id), false);
    }

    // ── Dates are Nepali, in filters too ─────────────────────────────────────

    public function test_the_date_filters_use_the_bikram_sambat_picker(): void
    {
        // The house data-table gained a `bsdate` field type for this, so every
        // module gets it — not just Examination.
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment'))
            ->assertOk()
            // The picker runs in compact mode here, so it renders no "(B.S.)"
            // label — its converter is the reliable signature.
            ->assertSee('NepaliFunctions.BS2AD', false)
            // and no raw browser date input on the filter row
            ->assertDontSee('<input type="date" name="from"', false);
    }

    // ── Every screen carries the house header ────────────────────────────────

    public function test_every_examination_screen_uses_the_house_page_header(): void
    {
        foreach ([
            'admin/assessment/dashboard',
            'admin/assessment/marks',
            'admin/assessment/schedule',
            'admin/assessment/results',
            'admin/assessment/reports',
            'admin/assessment/analytics',
        ] as $path) {
            $this->actingAs($this->admin)
                ->get($this->tenantUrl($this->tenant, $path))
                ->assertOk()
                ->assertSee('app-content-header', false);
        }
    }

    public function test_the_dashboard_uses_house_stat_cards(): void
    {
        $this->make();

        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/dashboard'))
            ->assertOk()
            // <x-stat-card> paints from the theme variables rather than a
            // bespoke palette, which is how it stays right in dark mode.
            ->assertSee('var(--color-background-secondary)', false)
            ->assertSee('Awaiting verification');
    }

    public function test_staff_without_permission_still_cannot_export(): void
    {
        $outsider = $this->createTenantUser($this->tenant, [
            'user_type' => 2, 'staff_role' => 'librarian', 'permissions' => [],
        ]);

        $response = $this->actingAs($outsider)
            ->get($this->tenantUrl($this->tenant, 'admin/assessment/export'));

        $this->assertContains($response->status(), [403, 302]);
    }

    public function test_another_school_cannot_export_these_assessments(): void
    {
        $this->make(['name' => 'Alpha Annual']);

        $beta = $this->createTenant('beta');
        $betaAdmin = $this->createTenantUser($beta, ['user_type' => 1]);

        tenancy()->end();
        tenancy()->initialize($beta);

        $csv = $this->actingAs($betaAdmin)
            ->get($this->tenantUrl($beta, 'admin/assessment/export'))
            ->assertOk()->streamedContent();

        $this->assertStringNotContainsString('Alpha Annual', $csv);
    }
}
