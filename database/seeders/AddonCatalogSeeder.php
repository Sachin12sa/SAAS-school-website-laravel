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
 */
class AddonCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::addons() as $addon) {
            AddonCatalog::updateOrCreate(['slug' => $addon['slug']], $addon);
        }

        $this->command->info('✓ Add-on catalog seeded: ' . implode(', ', array_column(self::addons(), 'name')));
    }

    private static function addons(): array
    {
        return [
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

            // ── AI Starter ────────────────────────────────────────────────────
            [
                'slug'             => 'ai_starter',
                'name'             => 'AI Starter',
                'description'      => 'AI-powered content generators. Draft notices, SMS messages, homework assignments, report card remarks, and website content instantly.',
                'features'         => [
                    'ai_notices', 'ai_sms', 'ai_homework',
                    'ai_report_remarks', 'ai_website_content',
                ],
                'price'            => 1500,
                'currency'         => 'NPR',
                'billing_interval' => 'month',
                'badge'            => 'New',
                'sort_order'       => 30,
                'is_active'        => true,
            ],

            // ── AI Pro ────────────────────────────────────────────────────────
            [
                'slug'             => 'ai_pro',
                'name'             => 'AI Pro',
                'description'      => 'Everything in AI Starter plus data insights. Get AI-generated summaries of attendance trends, fee collection status, and exam performance.',
                'features'         => [
                    'ai_notices', 'ai_sms', 'ai_homework',
                    'ai_report_remarks', 'ai_website_content',
                    'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
                ],
                'price'            => 3000,
                'currency'         => 'NPR',
                'billing_interval' => 'month',
                'badge'            => 'Popular',
                'sort_order'       => 40,
                'is_active'        => true,
            ],

            // ── AI Unlimited ──────────────────────────────────────────────────
            [
                'slug'             => 'ai_unlimited',
                'name'             => 'AI Unlimited',
                'description'      => 'Full AI suite. Generators, insights, School Copilot chat assistant, student risk analysis, and AI knowledge base. The complete AI experience.',
                'features'         => [
                    'ai_notices', 'ai_sms', 'ai_homework',
                    'ai_report_remarks', 'ai_website_content',
                    'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
                    'ai_copilot', 'ai_risk_analysis', 'ai_knowledge_base',
                ],
                'price'            => 5000,
                'currency'         => 'NPR',
                'billing_interval' => 'month',
                'badge'            => 'Best Value',
                'sort_order'       => 50,
                'is_active'        => true,
            ],
        ];
    }
}
