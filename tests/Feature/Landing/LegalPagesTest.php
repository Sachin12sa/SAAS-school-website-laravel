<?php

namespace Tests\Feature\Landing;

use App\Models\Plan;
use App\Models\SchoolRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Launch requirement: public legal pages exist and school registration
 * cannot be submitted without explicit agreement (children's data).
 */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    private function centralUrl(string $path): string
    {
        return 'http://'.config('tenancy.central_domains')[0].'/'.ltrim($path, '/');
    }

    private function validRegistration(array $overrides = []): array
    {
        $plan = Plan::where('is_active', true)->first()
            ?? Plan::firstOrCreate(
                ['slug' => 'pro'],
                ['name' => 'Pro', 'price' => 1, 'currency' => 'NPR', 'period_type' => 'months',
                 'period_value' => 1, 'is_active' => true, 'features' => []]
            );

        return array_merge([
            'school_name'           => 'Consent Test School',
            'subdomain'             => 'consent-test',
            'admin_name'            => 'Head Admin',
            'admin_email'           => 'head@consent-test.example.com',
            'admin_phone'           => '9800000000',
            'school_type'           => 'secondary',
            'plan_slug'             => $plan->slug,
            'password'              => 'secret-password',
            'password_confirmation' => 'secret-password',
            'agree_terms'           => '1',
        ], $overrides);
    }

    public function test_privacy_policy_page_renders(): void
    {
        $this->get($this->centralUrl('/privacy-policy'))
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('data controller');
    }

    public function test_terms_of_service_page_renders(): void
    {
        $this->get($this->centralUrl('/terms-of-service'))
            ->assertOk()
            ->assertSee('Terms of Service')
            ->assertSee('The School owns its data');
    }

    public function test_registration_without_consent_is_rejected(): void
    {
        $payload = $this->validRegistration();
        unset($payload['agree_terms']);

        $response = $this->from($this->centralUrl('/'))
            ->post($this->centralUrl('/register-school'), $payload);

        $response->assertSessionHasErrors('agree_terms');
        $this->assertSame(0, SchoolRegistration::count());
    }

    public function test_registration_with_consent_succeeds(): void
    {
        $response = $this->from($this->centralUrl('/'))
            ->post($this->centralUrl('/register-school'), $this->validRegistration());

        $response->assertSessionHasNoErrors();
        $this->assertSame(1, SchoolRegistration::where('subdomain', 'consent-test')->count());
    }
}
