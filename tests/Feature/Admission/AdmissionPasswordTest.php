<?php

namespace Tests\Feature\Admission;

use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Services\Admission\AdmissionPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * School Settings → Admission → admission_default_password drives the password a
 * new student gets when the admin leaves the field blank. Every scheme falls
 * back to a strong random password when its source value is missing.
 */
class AdmissionPasswordTest extends TestCase
{
    use RefreshDatabase;
    use CreatesTenants;

    private Tenant $tenant;
    private AdmissionPassword $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->createTenant('alpha');
        tenancy()->initialize($this->tenant);
        $this->svc = new AdmissionPassword();
    }

    protected function tearDown(): void
    {
        $this->tearDownTenancy();
        parent::tearDown();
    }

    public function test_default_scheme_is_random(): void
    {
        $this->assertSame('random', $this->svc->scheme());
        // random ignores the dob/mobile inputs and is at least 10 chars.
        $this->assertGreaterThanOrEqual(10, strlen($this->svc->generate('2010-05-09', '9812345678')));
    }

    public function test_dob_scheme_uses_ddmmyyyy_with_random_fallback(): void
    {
        SiteSetting::set('admission_default_password', 'dob');

        $this->assertSame('09052010', $this->svc->generate('2010-05-09', null));
        // No DOB → must still return a usable (non-empty) password.
        $this->assertGreaterThanOrEqual(10, strlen($this->svc->generate(null, null)));
    }

    public function test_mobile_scheme_strips_non_digits_with_fallback(): void
    {
        SiteSetting::set('admission_default_password', 'mobile');

        $this->assertSame('9812345678', $this->svc->generate(null, '98-1234 5678'));
        // Too short to be a real number → random fallback.
        $this->assertGreaterThanOrEqual(10, strlen($this->svc->generate(null, '12')));
    }

    public function test_custom_scheme_uses_setting_with_fallback(): void
    {
        SiteSetting::set('admission_default_password', 'custom');
        SiteSetting::set('admission_custom_password', 'Welcome@2024');
        $this->assertSame('Welcome@2024', $this->svc->generate('2010-05-09', '9812345678'));

        // Custom selected but no value set → random fallback (never blank).
        SiteSetting::set('admission_custom_password', '');
        $this->assertGreaterThanOrEqual(10, strlen($this->svc->generate(null, null)));
    }

    public function test_invalid_scheme_falls_back_to_random(): void
    {
        SiteSetting::set('admission_default_password', 'nonsense');
        $this->assertSame('random', $this->svc->scheme());
    }
}
