<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Billing engine guardrails:
 * 1. recurring_billing_schedules — add skip_months (JSON array of month numbers to skip)
 *    Example: [4, 5] = skip April and May (Baisakh/Jestha summer break)
 *    Values: 1=Jan/Baisakh, 2=Feb, ... 12=Dec
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_billing_schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('recurring_billing_schedules', 'skip_months')) {
                $table->json('skip_months')->nullable()->after('due_day')
                    ->comment('Month numbers (1-12) to skip billing — e.g. [4,5] skips April and May');
            }
            if (! Schema::hasColumn('recurring_billing_schedules', 'skip_suspended_students')) {
                $table->boolean('skip_suspended_students')->default(true)->after('skip_months')
                    ->comment('If true, suspended/inactive students do not get billed for variable fees (hostel/transport/canteen)');
            }
        });
    }

    public function down(): void
    {
        Schema::table('recurring_billing_schedules', function (Blueprint $table) {
            $table->dropColumn(['skip_months', 'skip_suspended_students']);
        });
    }
};
