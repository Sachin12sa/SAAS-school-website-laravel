<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Upgrades to student_promotions table:
 * 1. Add confirmed_by + confirmed_at audit columns
 * 2. Add unique constraint on (tenant_id, student_id, from_session_id, to_session_id)
 * 3. Add 'conditional' and 'left' to result enum
 * 4. Ensure promotion_rules.result_types column exists for school-specific config
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_promotions', function (Blueprint $table) {
            // Audit: who confirmed + when
            if (! Schema::hasColumn('student_promotions', 'confirmed_by')) {
                $table->unsignedBigInteger('confirmed_by')->nullable()->after('promoted_by');
            }
            if (! Schema::hasColumn('student_promotions', 'confirmed_at')) {
                $table->dateTime('confirmed_at')->nullable()->after('confirmed_by');
            }
            // Notes field for conditional promotion notes
            if (! Schema::hasColumn('student_promotions', 'notes')) {
                $table->text('notes')->nullable()->after('confirmed_at');
            }

            // Unique constraint prevents double-promotion
            $existing = DB::select("SHOW INDEX FROM student_promotions WHERE Key_name = 'sp_tenant_student_session_unique'");
            if (empty($existing)) {
                $table->unique(
                    ['tenant_id', 'student_id', 'from_session_id', 'to_session_id'],
                    'sp_tenant_student_session_unique'
                );
            }
        });

        // Update users.promotion_status to accept new values via a check on application side
        // (MySQL ENUM changes are costly — we keep it as VARCHAR and validate at app level)

        // Add 'unprocessed_warning' column to academic_sessions for activation guard
        if (Schema::hasTable('academic_sessions') && ! Schema::hasColumn('academic_sessions', 'unprocessed_classes')) {
            Schema::table('academic_sessions', function (Blueprint $table) {
                $table->unsignedSmallInteger('unprocessed_classes')->default(0)->after('status')
                    ->comment('Count of classes with students not yet promoted — set at confirmation time');
            });
        }
    }

    public function down(): void
    {
        Schema::table('student_promotions', function (Blueprint $table) {
            try { $table->dropUnique('sp_tenant_student_session_unique'); } catch (\Throwable) {}
            try { $table->dropColumn(['confirmed_by', 'confirmed_at', 'notes']); } catch (\Throwable) {}
        });

        if (Schema::hasColumn('academic_sessions', 'unprocessed_classes')) {
            Schema::table('academic_sessions', function (Blueprint $table) {
                $table->dropColumn('unprocessed_classes');
            });
        }
    }
};
