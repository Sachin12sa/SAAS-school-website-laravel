<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Restructure plans to the 4-tier Shikshara branding.
 *
 * Before:  Free / Silver / Gold / Premium / Pro / Max (6 tiers, legacy names)
 * After:   Shikshara Free / Shikshara Lite / Shikshara Pro / Shikshara Max (4 tiers)
 *
 * Actions:
 *  1. Rename existing 'free' plan → 'Shikshara Free'
 *  2. Insert 'lite' plan (Shikshara Lite, NPR 2,999) if not exists
 *  3. Update 'pro' → name 'Shikshara Pro', price NPR 7,999, is_recommended = true
 *  4. Update 'max' → name 'Shikshara Max', price NPR 14,999
 *  5. Deactivate legacy silver / gold / premium plans (is_active = false)
 *     (Not deleted — tenants on those plans keep access until they renew)
 *
 * Safe to re-run (idempotent).
 * The PlanSeeder handles feature merging; this migration handles DB records.
 */
return new class extends Migration
{
    /** Shikshara Lite canonical features. */
    private const LITE_FEATURES = [
        'sms', 'attendance', 'fee_management',
        'examination', 'communication', 'homework',
        'website',
        'library', 'certificate', 'id_cards', 'multi_class',
        'smart_timetable',
        'human_resource', 'reception',
        'chat',
    ];

    public function up(): void
    {
        $now = now();

        // 1. Rename 'free' → 'Shikshara Free'
        DB::table('plans')
            ->where('slug', 'free')
            ->update([
                'name'       => 'Shikshara Free',
                'updated_at' => $now,
            ]);

        // 2. Insert 'lite' (Shikshara Lite) if it does not yet exist
        $liteExists = DB::table('plans')->where('slug', 'lite')->exists();
        if (! $liteExists) {
            DB::table('plans')->insert([
                'name'              => 'Shikshara Lite',
                'slug'              => 'lite',
                'price'             => 2999.00,
                'discount'          => 0.00,
                'currency'          => 'NPR',
                'interval'          => 'month',
                'period_type'       => 'months',
                'period_value'      => 1,
                'features'          => json_encode(self::LITE_FEATURES),
                'student_limit'     => 0,
                'parents_limit'     => 0,
                'staff_limit'       => 0,
                'teacher_limit'     => 0,
                'is_active'         => 1,
                'is_recommended'    => 0,
                'is_free_trial'     => 0,
                'show_website'      => 1,
                'stripe_price_id'   => null,
                'khalti_product_id' => null,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }

        // 3. Update 'pro' → Shikshara Pro, NPR 7,999, is_recommended = true
        DB::table('plans')
            ->where('slug', 'pro')
            ->update([
                'name'           => 'Shikshara Pro',
                'price'          => 7999.00,
                'is_recommended' => 1,
                'updated_at'     => $now,
            ]);

        // 4. Update 'max' → Shikshara Max, NPR 14,999
        DB::table('plans')
            ->where('slug', 'max')
            ->update([
                'name'           => 'Shikshara Max',
                'price'          => 14999.00,
                'is_recommended' => 0,
                'updated_at'     => $now,
            ]);

        // 5. Deactivate legacy plans — tenants on these plans keep access
        //    until they renew; RecurringBilling will prompt them to upgrade.
        DB::table('plans')
            ->whereIn('slug', ['silver', 'gold', 'premium'])
            ->update([
                'is_active'   => 0,
                'show_website'=> 0,
                'updated_at'  => $now,
            ]);
    }

    public function down(): void
    {
        $now = now();

        // Restore legacy plan names / prices (approximate rollback)
        DB::table('plans')->where('slug', 'free')
            ->update(['name' => 'Free', 'updated_at' => $now]);
        DB::table('plans')->where('slug', 'lite')->delete();
        DB::table('plans')->where('slug', 'pro')
            ->update(['name' => 'Pro', 'price' => 14999.00, 'is_recommended' => 0, 'updated_at' => $now]);
        DB::table('plans')->where('slug', 'max')
            ->update(['name' => 'Max', 'price' => 29999.00, 'updated_at' => $now]);
        DB::table('plans')
            ->whereIn('slug', ['silver', 'gold', 'premium'])
            ->update(['is_active' => 1, 'show_website' => 1, 'updated_at' => $now]);
    }
};
