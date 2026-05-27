<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * VidyaSetu subscription plan seeder.
 *
 * Run:  php artisan db:seed --class=PlanSeeder
 * Safe to re-run — creates plan if missing, merges canonical features if exists.
 * Prices and limits are never overwritten on existing plans.
 *
 * ─── Tiers ───────────────────────────────────────────────────────────────────
 *  Free     NPR 0       14-day trial · Core SMS portal only
 *  Silver   NPR 2,499   Core school management · small schools
 *  Gold     NPR 4,999   Full academic + HR/Reception ← RECOMMENDED
 *  Premium  NPR 9,999   Gold + Finance, QR, Live class
 *  Pro      NPR 14,999  Premium + 6 AI generators + 3 AI insights (Groq)
 *  Max      NPR 29,999  Pro + AI copilot suite · unlimited AI usage
 *
 * Health, Inventory, and the add-on AI tiers are still sold separately.
 * Pro and Max bundle AI generators and insights directly in the plan price.
 * All plans: unlimited students/parents/staff/teachers (0 = unlimited).
 * ─────────────────────────────────────────────────────────────────────────────
 */
class PlanSeeder extends Seeder
{
    /** Features sold as add-ons — must never appear inside a plan's features. */
    private const ADDON_FEATURES = [
        'health', 'inventory', 'hostel',
        'ai_notices', 'ai_sms', 'ai_homework', 'ai_report_remarks', 'ai_website_content',
        'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
        'ai_copilot', 'ai_risk_analysis', 'ai_knowledge_base',
    ];

    public function run(): void
    {
        // Remove add-on features from every plan that currently has them.
        // Safe to re-run — idempotent strip.
        foreach (Plan::all() as $plan) {
            $cleaned = array_values(array_filter(
                $plan->features ?? [],
                fn($f) => ! in_array($f, self::ADDON_FEATURES, strict: true),
            ));

            if ($cleaned !== ($plan->features ?? [])) {
                $plan->update(['features' => $cleaned]);
            }
        }

        // Create or merge canonical plan definitions.
        foreach (self::plans() as $data) {
            $record = Plan::firstOrCreate(['slug' => $data['slug']], $data);

            // Merge: add missing non-addon features without overwriting prices.
            $existing = $record->features ?? [];
            $merged   = array_values(array_unique(array_merge($existing, $data['features'])));

            if ($merged !== $existing) {
                $record->update(['features' => $merged]);
            }
        }

        $this->command->info('✓ Plans seeded: ' . implode(', ', array_column(self::plans(), 'name')));
        $this->command->info('  Pro and Max bundle AI generators + insights in the plan price.');
        $this->command->info('  Health, Inventory, and add-on AI tiers are sold separately.');
    }

    private static function plans(): array
    {
        $unlimited = [
            'student_limit' => 0,
            'parents_limit' => 0,
            'staff_limit'   => 0,
            'teacher_limit' => 0,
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
                'stripe_price_id' => null,
                'features' => [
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
                'stripe_price_id' => null,
                'features' => [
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
                'stripe_price_id' => null,
                'features' => [
                    // Core
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    // Website
                    'website',
                    // Full Academic
                    'library', 'live_class', 'certificate', 'id_cards',
                    'multi_class', 'advanced_reports',
                    'smart_timetable', 'timetable_conflicts',
                    // Operations
                    'human_resource', 'reception',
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
                'stripe_price_id' => null,
                'features' => [
                    // Core
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    // Website
                    'website',
                    // Full Academic
                    'library', 'live_class', 'certificate', 'id_cards',
                    'multi_class', 'advanced_reports',
                    'smart_timetable', 'timetable_conflicts',
                    'schedule_substitution', 'schedule_exchange', 'workload_payroll',
                    // Full Finance & Operations (inventory/health/hostel sold as add-ons)
                    'human_resource', 'staff_contracts', 'office_accounting',
                    'reception', 'transport',
                    // Chat
                    'chat',
                    // Upcoming
                    'qr_attendance',
                ],
                ...$unlimited,
            ],

            // ── Pro ───────────────────────────────────────────────────────────
            // Everything in Premium, plus AI content generators and data insights
            // bundled into the plan price.  During testing all AI runs on Groq
            // (free provider) — no Claude/OpenAI API key required.
            // When the school purchases an ai_pro or ai_unlimited add-on later,
            // they automatically get Claude/OpenAI with no plan changes needed.
            [
                'name'           => 'Pro',
                'slug'           => 'pro',
                'price'          => 14999,
                'discount'       => 0,
                'currency'       => 'NPR',
                'interval'       => 'month',
                'period_type'    => 'months',
                'period_value'   => 1,
                'is_free_trial'  => false,
                'is_recommended' => false,
                'show_website'   => true,
                'is_active'      => true,
                'stripe_price_id' => null,
                'features' => [
                    // ── All Premium features ──────────────────────────────────
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    'website',
                    'library', 'live_class', 'certificate', 'id_cards',
                    'multi_class', 'advanced_reports',
                    'smart_timetable', 'timetable_conflicts',
                    'schedule_substitution', 'schedule_exchange', 'workload_payroll',
                    'human_resource', 'staff_contracts', 'office_accounting',
                    'reception', 'transport',
                    'chat',
                    'qr_attendance',
                    // ── Bundled AI: Content Generators ────────────────────────
                    'ai_notices',
                    'ai_sms',
                    'ai_homework',
                    'ai_report_remarks',
                    'ai_website_content',
                    'ai_leave_application',
                    // ── Bundled AI: Data Insights ─────────────────────────────
                    'ai_attendance_insight',
                    'ai_fee_insight',
                    'ai_exam_insight',
                ],
                ...$unlimited,
            ],

            // ── Max ───────────────────────────────────────────────────────────
            // Everything in Pro, plus the full AI copilot suite (copilot, risk
            // analysis, knowledge base) and upcoming power features.
            // AI usage is unlimited (PHP_INT_MAX in PLAN_LIMITS).
            [
                'name'           => 'Max',
                'slug'           => 'max',
                'price'          => 29999,
                'discount'       => 0,
                'currency'       => 'NPR',
                'interval'       => 'month',
                'period_type'    => 'months',
                'period_value'   => 1,
                'is_free_trial'  => false,
                'is_recommended' => false,
                'show_website'   => true,
                'is_active'      => true,
                'stripe_price_id' => null,
                'features' => [
                    // ── All Pro features ──────────────────────────────────────
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    'website',
                    'library', 'live_class', 'certificate', 'id_cards',
                    'multi_class', 'advanced_reports',
                    'smart_timetable', 'timetable_conflicts',
                    'schedule_substitution', 'schedule_exchange', 'workload_payroll',
                    'human_resource', 'staff_contracts', 'office_accounting',
                    'reception', 'transport',
                    'chat',
                    'qr_attendance',
                    'ai_notices',
                    'ai_sms',
                    'ai_homework',
                    'ai_report_remarks',
                    'ai_website_content',
                    'ai_leave_application',
                    'ai_attendance_insight',
                    'ai_fee_insight',
                    'ai_exam_insight',
                    // ── Bundled AI: Copilot Suite ─────────────────────────────
                    'ai_copilot',
                    'ai_risk_analysis',
                    'ai_knowledge_base',
                    // ── Power / Upcoming ──────────────────────────────────────
                    'custom_domain',
                    'bulk_sms_email',
                ],
                ...$unlimited,
            ],
        ];
    }
}
