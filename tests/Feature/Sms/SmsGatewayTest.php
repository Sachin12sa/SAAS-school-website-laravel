<?php

namespace Tests\Feature\Sms;

use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Services\Sms\SmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * Each school configures its own SMS gateway in School Settings
 * (sms_gateway_provider / _token / _sender_id). SmsGateway must honour those
 * per-tenant settings, falling back to the platform default in config.
 */
class SmsGatewayTest extends TestCase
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

    public function test_uses_tenant_aakash_gateway_and_token(): void
    {
        SiteSetting::set('sms_gateway_provider', 'aakash');
        SiteSetting::set('sms_gateway_token', 'tenant-aakash-token');
        Http::fake(['sms.aakashsms.com/*' => Http::response(['status' => true], 200)]);

        (new SmsGateway())->send('9841000000', 'Hello');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'aakashsms.com')
            && $request['auth_token'] === 'tenant-aakash-token'
            && $request['to'] === '9779841000000');
    }

    public function test_sparrow_uses_tenant_token_and_sender_id(): void
    {
        SiteSetting::set('sms_gateway_provider', 'sparrow');
        SiteSetting::set('sms_gateway_token', 'tenant-sparrow-token');
        SiteSetting::set('sms_gateway_sender_id', 'MySchool');
        Http::fake(['api.sparrowsms.com/*' => Http::response(['response_code' => 200], 200)]);

        (new SmsGateway())->send('9841000000', 'Hello');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'sparrowsms.com')
            && $request['token'] === 'tenant-sparrow-token'
            && $request['from'] === 'MySchool');
    }

    public function test_falls_back_to_platform_default_when_unset(): void
    {
        config(['services.sms.driver' => 'log']); // platform default
        Http::fake();

        (new SmsGateway())->send('9841000000', 'Hello'); // no tenant provider -> log driver

        Http::assertNothingSent();
    }

    public function test_unsupported_gateway_is_graceful(): void
    {
        SiteSetting::set('sms_gateway_provider', 'ncell'); // no integration yet
        Http::fake();

        // Must not throw — SMS is best-effort and never breaks the calling action.
        (new SmsGateway())->send('9841000000', 'Hello');

        Http::assertNothingSent();
    }
}
