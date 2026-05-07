<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * VidyaSetu subscription plan seeder.
 *
 * Run:  php artisan db:seed --class=PlanSeeder
 * Safe to re-run — uses firstOrCreate keyed on slug.
 *
 * ─── Tiers ───────────────────────────────────────────────────────────────────
 *  Free     NPR 0      14-day trial · Core SMS portal only
 *  Silver   NPR 2,499  Core + Website + Docs · small schools
 *  Gold     NPR 4,999  Silver + full Academic + HR/Reception/Health ← RECOMMENDED
 *  Premium  NPR 9,999  Gold + Finance, Inventory, QR, Live class
 *
 * All plans: unlimited students/parents/staff/teachers (0 = unlimited).
 * ─────────────────────────────────────────────────────────────────────────────
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::plans() as $plan) {
            Plan::firstOrCreate(['slug' => $plan['slug']], $plan);
        }

        $this->command->info('✓ Plans seeded: ' . implode(', ', array_column(self::plans(), 'name')));
    }

    private static function plans(): array
    {
        $unlimited = [
            'student_limit'  => 0,
            'parents_limit'  => 0,
            'staff_limit'    => 0,
            'teacher_limit'  => 0,
        ];

        return [
            // ── Free (trial) ──────────────────────────────────────────────────
            [
                'name'           => 'Free',
                'slug'           => 'free',
                'price'          => 0,
                'discount'       => 0,
                'currency'       => 'NPR',
                'interval'       => 'month',
                'period_type'    => 'days',
                'period_value'   => 14,
                'is_free_trial'  => true,
                'is_recommended' => false,
                'show_website'   => false,
                'is_active'      => true,
                'stripe_price_id'=> null,
                'features'       => [
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                ],
                ...$unlimited,
            ],

            // ── Silver ────────────────────────────────────────────────────────
            [
                'name'           => 'Silver',
                'slug'           => 'silver',
                'price'          => 2499,
                'discount'       => 0,
                'currency'       => 'NPR',
                'interval'       => 'month',
                'period_type'    => 'months',
                'period_value'   => 1,
                'is_free_trial'  => false,
                'is_recommended' => false,
                'show_website'   => false,
                'is_active'      => true,
                'stripe_price_id'=> null,
                'features'       => [
                    // Core SMS — no website; website starts from Gold
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    'certificate', 'id_cards', 'chat',
                ],
                ...$unlimited,
            ],

            // ── Gold (Recommended) ────────────────────────────────────────────
            [
                'name'           => 'Gold',
                'slug'           => 'gold',
                'price'          => 4999,
                'discount'       => 0,
                'currency'       => 'NPR',
                'interval'       => 'month',
                'period_type'    => 'months',
                'period_value'   => 1,
                'is_free_trial'  => false,
                'is_recommended' => true,
                'show_website'   => true,
                'is_active'      => true,
                'stripe_price_id'=> null,
                'features'       => [
                    // Core
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    // Website
                    'website',
                    // Full Academic
                    'library', 'live_class', 'certificate', 'id_cards',
                    'multi_class', 'advanced_reports',
                    // Operations (core ops)
                    'human_resource', 'reception', 'health',
                    // Chat
                    'chat',
                ],
                ...$unlimited,
            ],

            // ── Premium ───────────────────────────────────────────────────────
            [
                'name'           => 'Premium',
                'slug'           => 'premium',
                'price'          => 9999,
                'discount'       => 0,
                'currency'       => 'NPR',
                'interval'       => 'month',
                'period_type'    => 'months',
                'period_value'   => 1,
                'is_free_trial'  => false,
                'is_recommended' => false,
                'show_website'   => true,
                'is_active'      => true,
                'stripe_price_id'=> null,
                'features'       => [
                    // Core
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    // Website
                    'website',
                    // Full Academic
                    'library', 'live_class', 'certificate', 'id_cards',
                    'multi_class', 'advanced_reports',
                    // Full Finance & Operations
                    'human_resource', 'office_accounting',
                    'reception', 'inventory', 'health',
                    // Chat
                    'chat',
                    // Upcoming — pre-granted for day-one unlock
                    'qr_attendance',
                ],
                ...$unlimited,
            ],
        ];
    }
}