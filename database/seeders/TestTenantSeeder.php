<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

class TestTenantSeeder extends Seeder
{
    public function run(): void
    {
        // School 1
        $tenant1 = Tenant::create([
            'name'      => 'Green Valley School',
            'email'     => 'admin@greenvalley.test',
            'subdomain' => 'greenvalley',
            'plan'      => 'trial',
            'status'    => 'active',
        ]);
        $tenant1->domains()->create([
            'domain' => 'greenvalley.yoursaas.test',
        ]);

        // School 2
        $tenant2 = Tenant::create([
            'name'      => 'Sunrise Academy',
            'email'     => 'admin@sunrise.test',
            'subdomain' => 'sunrise',
            'plan'      => 'basic',
            'status'    => 'active',
        ]);
        $tenant2->domains()->create([
            'domain' => 'sunrise.yoursaas.test',
        ]);

        $this->command->info('2 test tenants created.');
    }
}