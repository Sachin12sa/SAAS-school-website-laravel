<?php

namespace Tests\Concerns;

use App\Models\Tenant;
use App\Models\User;

/**
 * Builds tenants the same way production does: a tenants row plus a
 * domains row (`<subdomain>.<central domain>`) that
 * InitializeTenancyByDomain resolves on every tenant request.
 */
trait CreatesTenants
{
    protected function centralDomain(): string
    {
        return config('tenancy.central_domains')[0];
    }

    protected function createTenant(string $subdomain, array $overrides = []): Tenant
    {
        $tenant = Tenant::create(array_merge([
            'name'      => ucfirst($subdomain).' School',
            'email'     => "admin@{$subdomain}.example.com",
            'subdomain' => $subdomain,
            'plan'      => 'pro',
            'status'    => 'active',
        ], $overrides));

        $tenant->domains()->create([
            'domain' => $subdomain.'.'.$this->centralDomain(),
        ]);

        return $tenant;
    }

    protected function createTenantUser(Tenant $tenant, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'tenant_id' => $tenant->id,
            'user_type' => 1,           // school admin
            'status'    => 1,           // active
            'is_delete' => 0,
            'username'  => fake()->unique()->userName(),
        ], $overrides));
    }

    /** Absolute URL on the tenant's subdomain, e.g. http://alpha.yoursaas.test/admin/dashboard */
    protected function tenantUrl(Tenant $tenant, string $path = '/'): string
    {
        return 'http://'.$tenant->subdomain.'.'.$this->centralDomain().'/'.ltrim($path, '/');
    }

    protected function tearDownTenancy(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }
}
