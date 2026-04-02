<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Create the super admin account
        Admin::firstOrCreate(
            ['email' => 'admin@yoursaas.com'],
            [
                'name'     => 'Super Admin',
                'password' => Hash::make('superadmin123'),
                'role'     => 'super_admin',
            ]
        );

        // Seed default billing plans
        $plans = [
            [
                'name'     => 'Trial',
                'slug'     => 'trial',
                'price'    => 0,
                'currency' => 'NPR',
                'interval' => 'month',
                'features' => ['Up to 10 pages', 'News & events', 'Contact form', '1 admin user'],
                'is_active'=> true,
            ],
            [
                'name'     => 'Basic',
                'slug'     => 'basic',
                'price'    => 1999,
                'currency' => 'NPR',
                'interval' => 'month',
                'features' => ['Unlimited pages', 'News, events, teachers', 'Gallery', 'Online admissions', '3 admin users'],
                'is_active'=> true,
            ],
            [
                'name'     => 'Pro',
                'slug'     => 'pro',
                'price'    => 3999,
                'currency' => 'NPR',
                'interval' => 'month',
                'features' => ['Everything in Basic', 'Custom domain', 'Priority support', 'SMS/Stripe billing', 'Unlimited admins', 'API access'],
                'is_active'=> true,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::firstOrCreate(['slug' => $plan['slug']], $plan);
        }

        $this->command->info('Super admin created: admin@yoursaas.com / superadmin123');
        $this->command->info('3 billing plans seeded: trial, basic, pro');
    }
}