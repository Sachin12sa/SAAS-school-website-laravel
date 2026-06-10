<?php

namespace Tests\Feature\Onboarding;

use App\Models\AcademicSessionModel;
use App\Models\ClassModel;
use App\Models\FeeType;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * First-login setup wizard: a fresh school's admin is steered from the empty
 * dashboard into session → classes → fees, the wizard creates real records
 * under the right tenant, and non-admins can neither see it nor be redirected.
 */
class OnboardingWizardTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createTenant('fresh');
        $this->admin  = $this->createTenantUser($this->tenant); // user_type 1
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    // ── Redirect behaviour ─────────────────────────────────────────────────

    public function test_fresh_school_admin_is_redirected_from_dashboard_to_wizard(): void
    {
        $response = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));

        $response->assertRedirect();
        $this->assertStringContainsString('/admin/onboarding', $response->headers->get('Location'));
    }

    public function test_teacher_is_not_redirected_and_cannot_open_the_wizard(): void
    {
        $teacher = $this->createTenantUser($this->tenant, ['user_type' => 2]);

        $dashboard = $this->actingAs($teacher)
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));
        if ($dashboard->isRedirection()) {
            $this->assertStringNotContainsString('/admin/onboarding', $dashboard->headers->get('Location'));
        }

        // ADMIN_ONLY_PATHS denies the wizard itself to non-admin staff.
        $wizard = $this->actingAs($teacher)
            ->get($this->tenantUrl($this->tenant, '/admin/onboarding'));
        $this->assertTrue(
            $wizard->getStatusCode() === 403 || $wizard->isRedirection(),
            'Teacher must not be able to open the onboarding wizard.'
        );
        $this->assertFalse($wizard->isSuccessful());
    }

    public function test_wizard_page_renders_for_the_school_admin(): void
    {
        $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/onboarding'))
            ->assertOk()
            ->assertSee('Academic Session')
            ->assertSee('Classes');
    }

    // ── Step 1: session ────────────────────────────────────────────────────

    public function test_step_one_creates_a_current_academic_session(): void
    {
        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/onboarding/session'), [
                'name'       => '2081/82',
                'label'      => 'Academic Year 2081/82',
                'start_date' => '2024-04-13',
                'end_date'   => '2025-04-12',
            ])
            ->assertRedirect();

        tenancy()->initialize($this->tenant);
        $current = AcademicSessionModel::getCurrent();
        $this->assertNotNull($current);
        $this->assertSame('2081/82', $current->name);
        $this->assertSame($this->tenant->id, $current->tenant_id);
    }

    public function test_two_schools_can_use_the_same_session_name(): void
    {
        $other      = $this->createTenant('other');
        $otherAdmin = $this->createTenantUser($other);

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/onboarding/session'), ['name' => '2081/82'])
            ->assertSessionHasNoErrors();

        // Fresh client state for the second school's admin.
        $this->app['auth']->forgetGuards();

        $this->actingAs($otherAdmin)
            ->post($this->tenantUrl($other, '/admin/onboarding/session'), ['name' => '2081/82'])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            2,
            AcademicSessionModel::allTenants()->where('name', '2081/82')->count()
        );
    }

    // ── Step 2: classes ────────────────────────────────────────────────────

    public function test_step_two_creates_classes_with_sections(): void
    {
        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/onboarding/classes'), [
                'classes' => [
                    ['name' => 'Class 1', 'sections' => 'A, B'],
                    ['name' => 'Class 2', 'sections' => ''],
                    ['name' => '',        'sections' => 'ignored'],
                ],
            ])
            ->assertRedirect();

        tenancy()->initialize($this->tenant);
        $this->assertSame(2, ClassModel::where('is_delete', 0)->count());

        $classOne = ClassModel::where('name', 'Class 1')->first();
        $this->assertSame(['A', 'B'], $classOne->sections->pluck('name')->all());
    }

    public function test_resubmitting_classes_does_not_duplicate_them(): void
    {
        foreach ([1, 2] as $attempt) {
            $this->actingAs($this->admin)
                ->post($this->tenantUrl($this->tenant, '/admin/onboarding/classes'), [
                    'classes' => [['name' => 'Class 1', 'sections' => 'A']],
                ]);
        }

        tenancy()->initialize($this->tenant);
        $this->assertSame(1, ClassModel::where('name', 'Class 1')->where('is_delete', 0)->count());
    }

    // ── Step 3: fees + finish ──────────────────────────────────────────────

    public function test_finishing_with_fees_creates_fee_types_and_completes_onboarding(): void
    {
        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/onboarding/fees'), [
                'fees' => [
                    ['name' => 'Monthly Tuition', 'amount' => 1500, 'frequency' => 'monthly'],
                    ['name' => '', 'amount' => null, 'frequency' => 'monthly'], // blank row ignored
                ],
            ])
            ->assertRedirect();

        tenancy()->initialize($this->tenant);
        $this->assertSame(1, FeeType::where('is_delete', 0)->count());
        $this->assertTrue((bool) SiteSetting::get('onboarding_completed', false));
    }

    public function test_completed_school_admin_reaches_the_dashboard_normally(): void
    {
        tenancy()->initialize($this->tenant);
        SiteSetting::set('onboarding_completed', 1);
        tenancy()->end();

        $response = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));

        $this->assertFalse(
            $response->isRedirection()
                && str_contains((string) $response->headers->get('Location'), '/admin/onboarding'),
            'A completed school must not be bounced back into the wizard.'
        );
    }

    public function test_skip_stops_the_redirect(): void
    {
        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/onboarding/skip'))
            ->assertRedirect();

        $response = $this->actingAs($this->admin)
            ->get($this->tenantUrl($this->tenant, '/admin/dashboard'));

        if ($response->isRedirection()) {
            $this->assertStringNotContainsString('/admin/onboarding', $response->headers->get('Location'));
        }
    }

    public function test_wizard_records_belong_to_the_creating_tenant_only(): void
    {
        $other = $this->createTenant('other');

        $this->actingAs($this->admin)
            ->post($this->tenantUrl($this->tenant, '/admin/onboarding/classes'), [
                'classes' => [['name' => 'Class 1', 'sections' => 'A']],
            ]);

        tenancy()->initialize($other);
        $this->assertSame(0, ClassModel::count(), "Another school must not see the wizard's classes.");
    }
}
