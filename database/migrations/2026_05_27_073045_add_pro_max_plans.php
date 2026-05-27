<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Insert the Pro and Max subscription plans.
 *
 * Pro  (NPR 14,999/mo) — All Premium features + 6 AI generators + 3 AI insights,
 *                         all powered by Groq during the testing phase.
 * Max  (NPR 29,999/mo) — Everything in Pro + AI copilot suite (copilot,
 *                         risk analysis, knowledge base) + upcoming power features.
 *                         Unlimited AI usage (PHP_INT_MAX in AIFeatures::PLAN_LIMITS).
 *
 * Uses updateOrInsert keyed on slug so this migration is safe to re-run and
 * always writes the canonical feature set / price, even if an old stale Pro/Max
 * row already exists (e.g. created by a previous PlanSeeder run with wrong data).
 */
return new class extends Migration
{
    // ── Pro feature set ───────────────────────────────────────────────────────
    private const PRO_FEATURES = [
        // All Premium
        'sms', 'attendance', 'fee_management', 'examination', 'communication',
        'homework', 'website', 'library', 'live_class', 'certificate', 'id_cards',
        'multi_class', 'advanced_reports', 'smart_timetable', 'timetable_conflicts',
        'schedule_substitution', 'schedule_exchange', 'workload_payroll',
        'human_resource', 'staff_contracts', 'office_accounting', 'reception',
        'transport', 'chat', 'qr_attendance',
        // Bundled AI: Content Generators
        'ai_notices', 'ai_sms', 'ai_homework', 'ai_report_remarks',
        'ai_website_content', 'ai_leave_application',
        // Bundled AI: Data Insights
        'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
    ];

    // ── Max feature set ───────────────────────────────────────────────────────
    private const MAX_FEATURES = [
        // Everything in Pro
        'sms', 'attendance', 'fee_management', 'examination', 'communication',
        'homework', 'website', 'library', 'live_class', 'certificate', 'id_cards',
        'multi_class', 'advanced_reports', 'smart_timetable', 'timetable_conflicts',
        'schedule_substitution', 'schedule_exchange', 'workload_payroll',
        'human_resource', 'staff_contracts', 'office_accounting', 'reception',
        'transport', 'chat', 'qr_attendance',
        'ai_notices', 'ai_sms', 'ai_homework', 'ai_report_remarks',
        'ai_website_content', 'ai_leave_application',
        'ai_attendance_insight', 'ai_fee_insight', 'ai_exam_insight',
        // Bundled AI: Copilot Suite
        'ai_copilot', 'ai_risk_analysis', 'ai_knowledge_base',
        // Power / Upcoming
        'custom_domain', 'bulk_sms_email',
    ];

    public function up(): void
    {
        $now = now();

        // ── Pro ───────────────────────────────────────────────────────────────
        DB::table('plans')->updateOrInsert(
            ['slug' => 'pro'],
            [
                'name'             => 'Pro',
                'price'            => 14999.00,
                'discount'         => 0.00,
                'currency'         => 'NPR',
                'interval'         => 'month',
                'period_type'      => 'months',
                'period_value'     => 1,
                'features'         => json_encode(self::PRO_FEATURES),
                'student_limit'    => 0,
                'parents_limit'    => 0,
                'staff_limit'      => 0,
                'teacher_limit'    => 0,
                'is_active'        => 1,
                'is_recommended'   => 0,
                'is_free_trial'    => 0,
                'show_website'     => 1,
                'stripe_price_id'  => null,
                'khalti_product_id'=> null,
                'updated_at'       => $now,
            ]
        );

        // ── Max ───────────────────────────────────────────────────────────────
        DB::table('plans')->updateOrInsert(
            ['slug' => 'max'],
            [
                'name'             => 'Max',
                'price'            => 29999.00,
                'discount'         => 0.00,
                'currency'         => 'NPR',
                'interval'         => 'month',
                'period_type'      => 'months',
                'period_value'     => 1,
                'features'         => json_encode(self::MAX_FEATURES),
                'student_limit'    => 0,
                'parents_limit'    => 0,
                'staff_limit'      => 0,
                'teacher_limit'    => 0,
                'is_active'        => 1,
                'is_recommended'   => 0,
                'is_free_trial'    => 0,
                'show_website'     => 1,
                'stripe_price_id'  => null,
                'khalti_product_id'=> null,
                'updated_at'       => $now,
            ]
        );
    }

    public function down(): void
    {
        DB::table('plans')->whereIn('slug', ['pro', 'max'])->delete();
    }
};
