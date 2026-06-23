<?php

namespace Tests\Feature\Settings;

use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * School Settings page renders and saves. Also guards the cleanup pass that
 * removed the obsolete parent-portal toggles + the dead duplicate prefix fields
 * — they must not reappear on the page.
 */
class SchoolSettingsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_settings_page_renders_without_the_removed_fields(): void
    {
        $admin = $this->createTenantUser($this->tenant, ['email' => 'admin@alpha.test']);

        $response = $this->actingAs($admin)
            ->get($this->tenantUrl($this->tenant, '/admin/settings'));

        $response->assertOk();
        // A kept setting still renders…
        $response->assertSee('require_2fa_admin', false);
        // …the removed obsolete/dead fields do not.
        $response->assertDontSee('show_student_fee_to_parent');
        $response->assertDontSee('show_student_attendance_to_parent');
        $response->assertDontSee('allow_parent_child_switching');
        $response->assertDontSee('require_parent_email');
        $response->assertDontSee('payslip_prefix');
        // …and the dead/redundant config removed in the second cleanup pass.
        $response->assertDontSee('chat_student_daily_limit');
        $response->assertDontSee('leave_auto_notify');
        $response->assertDontSee('default_payment_account');
        $response->assertDontSee('default_locale');
    }

    public function test_settings_save_persists_values(): void
    {
        $admin = $this->createTenantUser($this->tenant, ['email' => 'admin@alpha.test']);

        $response = $this->actingAs($admin)->post(
            $this->tenantUrl($this->tenant, '/admin/settings'),
            [
                'school_name'               => 'Cleanup Test School',
                'attendance_notify_parents' => 'true',
            ]
        );
        $response->assertRedirect();

        tenancy()->initialize($this->tenant);
        $this->assertSame('Cleanup Test School', SiteSetting::get('school_name'));
        $this->assertSame('true', SiteSetting::get('attendance_notify_parents'));
    }
}
