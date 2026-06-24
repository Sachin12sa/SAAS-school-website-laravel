<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantSetup extends Command
{
    protected $signature   = 'tenant:setup
                              {--name= : School name}
                              {--subdomain= : Subdomain slug}
                              {--email= : Admin email}
                              {--password= : Admin password}';

    protected $description = 'Create a new school tenant with admin user and default settings';

    public function handle(): void
    {
        $name      = $this->option('name')      ?? $this->ask('School name');
        $subdomain = Str::slug(strtolower($this->option('subdomain') ?? $this->ask('Subdomain (e.g. greenvalley)')));
        $email     = $this->option('email')     ?? $this->ask('Admin email');
        $password  = $this->option('password')  ?? $this->secret('Admin password');

        $this->info("Creating tenant: {$name} at {$subdomain}." . Tenant::centralDomain());

        // Create tenant
        $tenant = Tenant::create([
            'name'      => $name,
            'email'     => $email,
            'subdomain' => $subdomain,
            'plan'      => 'trial',
            'status'    => 'active',
        ]);

        // Register domain
        $tenant->syncPrimaryDomain();

        // Initialize tenant context
        tenancy()->initialize($tenant);

        // Seed default settings
        $defaults = [
            'school_name'     => $name,
            'school_email'    => $email,
            'admission_open'  => 'true',
            'primary_color'   => '#0d2545',
            'secondary_color' => '#c8922a',
        ];
        foreach ($defaults as $key => $value) {
            \App\Models\SiteSetting::set($key, $value);
        }

        // Create admin user
        User::create([
            'tenant_id' => $tenant->id,
            'name'      => 'School Admin',
            'email'     => $email,
            'password'  => Hash::make($password),
            'role'      => 'admin',
            'user_type' => 1,
        ]);

        // Seed default homepage
        \App\Models\Page::create([
            'tenant_id'  => $tenant->id,
            'slug'       => 'home',
            'title'      => 'Home',
            'is_visible' => true,
        ]);

        // Seed header menu
        $menu = \App\Models\Menu::create([
            'tenant_id' => $tenant->id,
            'name'      => 'Main Menu',
            'location'  => 'header',
            'is_active' => true,
        ]);
        foreach ([['About', '/about'], ['News', '/news'], ['Events', '/events'], ['Teachers', '/teachers'], ['Contact', '/contact']] as $i => [$title, $url]) {
            \App\Models\MenuItem::create([
                'menu_id'    => $menu->id,
                'tenant_id'  => $tenant->id,
                'title'      => $title,
                'url'        => $url,
                'sort_order' => $i,
            ]);
        }

        // Seed recommended Smart Triggers — active and fully editable.
        \App\Models\SmartTrigger::createDefaults($tenant->id);

        // Seed recommended (general, all-staff) leave categories.
        \App\Models\StaffLeaveCategory::createDefaults($tenant->id);

        // Seed a complete, editable demo public website (every section).
        (new \App\Services\Website\WebsiteDemoSeeder())->seed($tenant->id);

        tenancy()->end();

        $this->info('');
        $this->info("✓ Tenant created successfully!");
        $this->table(
            ['Field', 'Value'],
            [
                ['URL',      $tenant->primaryUrl()],
                ['Admin',    $tenant->primaryUrl('/login')],
                ['Email',    $email],
                ['Password', '(as entered)'],
                ['Plan',     'trial'],
            ]
        );
    }
    
}
