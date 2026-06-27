<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // ── 1. Super Admin (central domain) ───────────────────────────────────
        // Logged in at: http://yoursaas.test/superadmin/login
        Admin::firstOrCreate(
            ['email' => 'superadmin@shikshara.test'],
            [
                'name'     => 'Super Admin',
                'password' => Hash::make('password'),
                'role'     => 'super_admin',
            ]
        );

        // ── 2. Subscription plans ─────────────────────────────────────────────
        $this->call(PlanSeeder::class);

        // ── 3. Add-on catalog (health, inventory, AI tiers) ───────────────────
        $this->call(AddonCatalogSeeder::class);

        // ── 4. Global quiz templates (practice + competition modes) ───────────
        $this->call(QuizTemplateSeeder::class);

        // ── 5. Demo School Tenant + all website content ───────────────────────
        $this->call(TenantWebsiteSeeder::class);
    }
}
