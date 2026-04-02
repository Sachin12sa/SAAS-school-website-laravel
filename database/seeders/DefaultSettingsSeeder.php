<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class DefaultSettingsSeeder extends Seeder
{
    // Default keys every school gets on signup
    protected array $defaults = [
        'school_name'        => 'My School',
        'school_tagline'     => 'Excellence in Education',
        'school_email'       => '',
        'school_phone'       => '',
        'school_address'     => '',
        'logo'               => '',
        'favicon'            => '',
        'primary_color'      => '#1a3c6e',
        'secondary_color'    => '#f5a623',
        'facebook'           => '',
        'twitter'            => '',
        'instagram'          => '',
        'youtube'            => '',
        'meta_title'         => '',
        'meta_description'   => '',
        'google_analytics'   => '',
        'admission_open'     => 'true',
    ];

    public function run(): void
    {
        Tenant::all()->each(function (Tenant $tenant) {
            tenancy()->initialize($tenant);

            foreach ($this->defaults as $key => $value) {
                SiteSetting::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'key' => $key],
                    ['value' => $value]
                );
            }

            tenancy()->end();
        });

        $this->command->info('Default settings seeded for all tenants.');
    }
}