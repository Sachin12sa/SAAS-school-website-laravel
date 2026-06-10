<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit-driven column additions:
 *
 * 1. inventory_products — add reorder_level (configurable per-product low-stock threshold)
 * 2. inventory_issues   — add status enum (pending/returned/overdue) for issue tracking
 * 3. clinic_visits      — add vital_alert flag for critical readings
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Per-product reorder threshold (replaces hardcoded <= 5)
        Schema::table('inventory_products', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_products', 'reorder_level')) {
                $table->decimal('reorder_level', 12, 2)->default(5)->after('stock_qty')
                    ->comment('Alert when stock_qty falls at or below this level');
            }
        });

        // 2. Issue status tracking
        Schema::table('inventory_issues', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_issues', 'status')) {
                $table->enum('status', ['pending', 'returned', 'overdue', 'partial_return'])
                    ->default('pending')->after('return_date');
            }
            if (! Schema::hasColumn('inventory_issues', 'returned_by')) {
                $table->unsignedBigInteger('returned_by')->nullable()->after('issued_by');
            }
        });

        // 3. Vital alert flag on clinic visits
        // No ->after('blood_pressure'): column ordering is cosmetic and the
        // anchor column may not exist on databases created before the
        // clinic_visits schema was corrected (see 2026_06_10 repair migration).
        Schema::table('clinic_visits', function (Blueprint $table) {
            if (! Schema::hasColumn('clinic_visits', 'vital_alert')) {
                $table->boolean('vital_alert')->default(false)
                    ->comment('True when temperature/pulse/BP is in critical range');
            }
            if (! Schema::hasColumn('clinic_visits', 'vital_alert_note')) {
                $table->string('vital_alert_note', 255)->nullable()
                    ->comment('Human-readable description of the critical reading');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_products', fn ($t) => $t->dropColumn('reorder_level'));
        Schema::table('inventory_issues',   fn ($t) => $t->dropColumn(['status', 'returned_by']));
        Schema::table('clinic_visits',      fn ($t) => $t->dropColumn(['vital_alert', 'vital_alert_note']));
    }
};
