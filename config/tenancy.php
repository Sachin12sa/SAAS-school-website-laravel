<?php

declare(strict_types=1);

use Stancl\Tenancy\Database\Models\Domain;

return [

    // Point to your custom model
    'tenant_model' => \App\Models\Tenant::class,

    // Your main platform domains (NOT tenant subdomains)
    'central_domains' => [
    'yoursaas.test',      // exact — NO wildcard, NO leading dot
    'localhost',
    'yoursaas.com',
    'www.yoursaas.com',
],

    /*
     * Single-database tenancy — Stancl still boots tenant context
     * (cache prefix, filesystem prefix) but we share one DB
     * and scope every query via tenant_id.
     */
    'bootstrappers' => [
        Stancl\Tenancy\Bootstrappers\CacheTenancyBootstrapper::class,
        Stancl\Tenancy\Bootstrappers\FilesystemTenancyBootstrapper::class,
        Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper::class,
        // NOTE: DatabaseTenancyBootstrapper intentionally excluded
        // because we use single-database + tenant_id columns
    ],

    'features' => [
        // Stancl\Tenancy\Features\UserImpersonation::class,
        // Stancl\Tenancy\Features\TelescopeTags::class,
        Stancl\Tenancy\Features\UniversalRoutes::class, // allows shared routes
    ],

    'migration_parameters' => [
        '--force' => true,
        '--path' => [database_path('migrations/tenant')],
        '--realpath' => true,
    ],

    'seeder_parameters' => [
        '--class' => 'TenantSeeder',
    ],
];