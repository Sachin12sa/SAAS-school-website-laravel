<?php

namespace Database\Seeders;

use App\Models\AddonCatalog;
use Illuminate\Database\Seeder;

/**
 * Seeds the add-on catalog available for purchase by schools.
 *
 * Run:  php artisan db:seed --class=AddonCatalogSeeder
 * Safe to re-run — uses updateOrCreate keyed on slug.
 *
 * Add-ons are features sold separately from base plans.
 * Any school on any plan can purchase any add-on.
 *
 * NOTE: AI access is NOT an add-on. It is granted per-school via the
 * Super Admin → Module Access → AI Tier selector (None / Starter / Pro / Unlimited).
 * The ai_starter / ai_pro / ai_unlimited catalog entries have been removed.
 */
class AddonCatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Hard-delete any leftover AI add-on rows from old seeds
        AddonCatalog::whereIn('slug', ['ai_starter', 'ai_pro', 'ai_unlimited'])->forceDelete();

        foreach (self::addons() as $addon) {
            AddonCatalog::updateOrCreate(['slug' => $addon['slug']], $addon);
        }

        $this->command->info('✓ Add-on catalog seeded: ' . implode(', ', array_column(self::addons(), 'name')));
    }

    private static function addons(): array
    {
        return [
            // ── School Website / CMS ──────────────────────────────────────────
            [
                'slug'             => 'website',
                'name'             => 'School Website / CMS',
                'description'      => 'Public school website with page builder, news, events, gallery, and a custom-domain option.',
                'features'         => ['website', 'custom_domain'],
                'price'            => 1000,
                'currency'         => 'NPR',
                'billing_interval' => 'month',
                'badge'            => null,
                'sort_order'       => 1,
                'is_active'        => true,
            ],

            // ── Hostel Management ─────────────────────────────────────────────
            [
                'slug'             => 'hostel',
                'name'             => 'Hostel Management',
                'description'      => 'Buildings, rooms, student allotments, hostel attendance, gate passes, warden assignments, and monthly hostel fee tracking.',
                'features'         => ['hostel'],
                'price'            => 1200,
                'currency'         => 'NPR',
                'billing_interval' => 'month',
                'badge'            => null,
                'sort_order'       => 5,
                'is_active'        => true,
            ],

            // ── Health System ─────────────────────────────────────────────────
            [
                'slug'             => 'health',
                'name'             => 'Health System',
                'description'      => 'Student health records, clinic visits, medical history, vaccination tracking, and health reports.',
                'features'         => ['health'],
                'price'            => 500,
                'currency'         => 'NPR',
                'billing_interval' => 'month',
                'badge'            => null,
                'sort_order'       => 10,
                'is_active'        => true,
            ],

            // ── Inventory Management ──────────────────────────────────────────
            [
                'slug'             => 'inventory',
                'name'             => 'Inventory Management',
                'description'      => 'Track school assets, stationery, lab equipment, and supplies with stock alerts and purchase orders.',
                'features'         => ['inventory'],
                'price'            => 800,
                'currency'         => 'NPR',
                'billing_interval' => 'month',
                'badge'            => null,
                'sort_order'       => 20,
                'is_active'        => true,
            ],

            // ── Quiz & Competition Add-on ───────────────────────────────────
            [
                'slug'             => 'quiz_competition',
                'name'             => 'Quiz & Competition Engine',
                'description'      => 'Smart practice quizzes, class and school competitions, global championships, leaderboards, and quiz analytics.',
                'features'         => [],
                'price'            => 1500,
                'currency'         => 'NPR',
                'billing_interval' => 'month',
                'badge'            => 'Premium',
                'sort_order'       => 30,
                'is_active'        => true,
            ],
        ];
    }
}
