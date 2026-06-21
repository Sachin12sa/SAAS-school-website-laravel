<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Shikshara — Shikshara Plan Seeder
 *
 * Run:  php artisan db:seed --class=PlanSeeder
 * Safe to re-run — creates plan if missing, merges canonical features if exists.
 * Prices and limits are never overwritten on existing plans.
 *
 * ─── Shikshara Tiers ─────────────────────────────────────────────────────────
 *  Shikshara Free   NPR 0        14-day trial · Core SMS portal only
 *  Shikshara Lite   NPR 2,999    Core school management · no AI
 *  Shikshara Pro    NPR 7,999    Full school + AI generators/insights/triggers ← RECOMMENDED
 *  Shikshara Max    NPR 14,999   Pro + full AI copilot suite + WhatsApp Bot
 *
 * Health, Inventory, and Hostel are sold as add-ons on all plans.
 * AI features are bundled into Pro and Max — add-ons let lower plans opt in.
 * All plans: unlimited students/parents/staff/teachers (0 = unlimited).
 * ─────────────────────────────────────────────────────────────────────────────
 */
class PlanSeeder extends Seeder
{
    /**
     * Features always sold as add-ons — must never be stripped from Pro/Max
     * by the cleanup step (they're added back from canonical defs),
     * but must never appear in Free or Lite plan features.
     *
     * Note: smart_triggers and whatsapp_bot are NOT add-ons — they are bundled
     * plan features (Pro gets smart_triggers; Max gets both).
     */
    private const ADDON_ONLY_FEATURES = [
        'health', 'inventory', 'hostel',
    ];

    /**
     * AI features bundled into Pro/Max but sold as add-ons on Lite/Free.
     * The cleanup step strips them from all plans, then the merge step
     * re-adds them from the canonical Pro/Max definitions.
     */
    private const AI_FEATURES = [
        'ai_notices', 'ai_sms', 'ai_homework', 'ai_report_remarks',
        'ai_website_content', 'ai_leave_application',
        'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
        'ai_copilot', 'ai_risk_analysis', 'ai_knowledge_base',
    ];

    public function run(): void
    {
        $stripFeatures = array_merge(self::ADDON_ONLY_FEATURES, self::AI_FEATURES);

        // ── Step 1: strip add-on-only + AI features from every plan ──────────
        // Safe to re-run — idempotent. Pro/Max get them back in step 2.
        foreach (Plan::all() as $plan) {
            $cleaned = array_values(array_filter(
                $plan->features ?? [],
                fn ($f) => ! in_array($f, $stripFeatures, strict: true),
            ));

            if ($cleaned !== ($plan->features ?? [])) {
                $plan->update(['features' => $cleaned]);
            }
        }

        // ── Step 2: create or merge canonical Shikshara plan definitions ─────
        foreach (self::plans() as $data) {
            $record = Plan::firstOrCreate(['slug' => $data['slug']], $data);

            // Merge: add any canonical features missing from the stored plan.
            // Never overwrites price, limits, or extra features admin added.
            $existing = $record->features ?? [];
            $merged   = array_values(array_unique(array_merge($existing, $data['features'])));

            if ($merged !== $existing) {
                $record->update(['features' => $merged]);
            }
        }

        $this->command->info('✓ Shikshara plans seeded: ' . implode(', ', array_column(self::plans(), 'name')));
        $this->command->info('  Pro bundles AI generators + insights + smart triggers (Groq — free).');
        $this->command->info('  Max adds full AI copilot suite + WhatsApp Bot.');
        $this->command->info('  Health, Inventory, Hostel remain add-ons on all plans.');
    }

    private static function plans(): array
    {
        // Default per-role Shikshara AI daily limits for Free plan.
        // Pro and Max override these with higher values below.
        $aiLimitsFree = [
            'admin_limit'    => 20,
            'teacher_limit'  => 10,
            'staff_limit'    => 5,
            'parents_limit'  => 5,
            'student_limit'  => 5,
            'ai_max_tokens'  => 400,   // short answers — trial plan
        ];
        $aiLimitsLite = ['admin_limit' => 30, 'teacher_limit' => 15, 'staff_limit' => 8,  'parents_limit' => 8,  'student_limit' => 8,  'ai_max_tokens' => 500];
        $aiLimitsPro  = ['admin_limit' => 50, 'teacher_limit' => 25, 'staff_limit' => 15, 'parents_limit' => 15, 'student_limit' => 15, 'ai_max_tokens' => 800];
        $aiLimitsMax  = ['admin_limit' => 150,'teacher_limit' => 75, 'staff_limit' => 40, 'parents_limit' => 40, 'student_limit' => 40, 'ai_max_tokens' => 1200];

        return [
            // ── Shikshara Free (trial) ────────────────────────────────────────
            [
                'name'            => 'Shikshara Free',
                'slug'            => 'free',
                'price'           => 0,
                'discount'        => 0,
                'currency'        => 'NPR',
                'interval'        => 'month',
                'period_type'     => 'days',
                'period_value'    => 14,
                'is_free_trial'   => true,
                'is_recommended'  => false,
                'show_website'    => false,
                'is_active'       => true,
                'stripe_price_id' => null,
                'features'        => [
                    // Core trial: portal + attendance + fees + exams + homework only.
                    // NO communication (notice board / bulk SMS/email) — that's Lite+.
                    'sms', 'attendance', 'fee_management',
                    'examination', 'homework',
                ],
                ...$aiLimitsFree,
            ],

            // ── Shikshara Lite ────────────────────────────────────────────────
            [
                'name'            => 'Shikshara Lite',
                'slug'            => 'lite',
                'price'           => 2999,
                'discount'        => 0,
                'currency'        => 'NPR',
                'interval'        => 'month',
                'period_type'     => 'months',
                'period_value'    => 1,
                'is_free_trial'   => false,
                'is_recommended'  => false,
                'show_website'    => true,
                'is_active'       => true,
                'stripe_price_id' => null,
                'features'        => [
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    'website',
                    'library', 'certificate', 'id_cards', 'multi_class',
                    'smart_timetable',
                    'human_resource', 'reception',
                    'chat',
                ],
                ...$aiLimitsLite,
            ],

            // ── Shikshara Pro (Recommended) ───────────────────────────────────
            [
                'name'            => 'Shikshara Pro',
                'slug'            => 'pro',
                'price'           => 7999,
                'discount'        => 0,
                'currency'        => 'NPR',
                'interval'        => 'month',
                'period_type'     => 'months',
                'period_value'    => 1,
                'is_free_trial'   => false,
                'is_recommended'  => true,
                'show_website'    => true,
                'is_active'       => true,
                'stripe_price_id' => null,
                'features'        => [
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    'website',
                    'library', 'certificate', 'id_cards', 'multi_class',
                    'smart_timetable', 'human_resource', 'reception', 'chat',
                    'live_class', 'advanced_reports', 'timetable_conflicts',
                    'schedule_substitution', 'schedule_exchange', 'workload_payroll',
                    'staff_contracts', 'office_accounting', 'transport',
                    'qr_attendance',
                    'smart_triggers',
                    'ai_notices', 'ai_sms', 'ai_homework', 'ai_report_remarks',
                    'ai_website_content', 'ai_leave_application',
                    'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
                    'course_planning',
                    'family_portal',     // Student + Parent self-service portal & mobile app — Pro & Max only
                ],
                ...$aiLimitsPro,
            ],

            // ── Shikshara Max ─────────────────────────────────────────────────
            [
                'name'            => 'Shikshara Max',
                'slug'            => 'max',
                'price'           => 14999,
                'discount'        => 0,
                'currency'        => 'NPR',
                'interval'        => 'month',
                'period_type'     => 'months',
                'period_value'    => 1,
                'is_free_trial'   => false,
                'is_recommended'  => false,
                'show_website'    => true,
                'is_active'       => true,
                'stripe_price_id' => null,
                'features'        => [
                    'sms', 'attendance', 'fee_management',
                    'examination', 'communication', 'homework',
                    'website',
                    'library', 'certificate', 'id_cards', 'multi_class',
                    'smart_timetable', 'human_resource', 'reception', 'chat',
                    'live_class', 'advanced_reports', 'timetable_conflicts',
                    'schedule_substitution', 'schedule_exchange', 'workload_payroll',
                    'staff_contracts', 'office_accounting', 'transport',
                    'qr_attendance',
                    'smart_triggers',
                    'ai_notices', 'ai_sms', 'ai_homework', 'ai_report_remarks',
                    'ai_website_content', 'ai_leave_application',
                    'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
                    'ai_copilot', 'ai_risk_analysis', 'ai_knowledge_base',
                    'whatsapp_bot', 'custom_domain', 'bulk_sms_email',
                    'course_planning',
                    'family_portal',     // Student + Parent self-service portal & mobile app — Pro & Max only
                ],
                ...$aiLimitsMax,
            ],
        ];
    }
}
