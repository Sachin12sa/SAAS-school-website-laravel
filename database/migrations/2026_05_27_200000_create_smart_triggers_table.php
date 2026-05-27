<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Smart Triggers — rule definitions.
 *
 * Schools create rules like:
 *   "If a student is absent 3 days in a row → draft an SMS to their parent"
 *   "If a fee is overdue 7 days → draft a reminder"
 *   "If attendance falls below 75% this month → draft a warning"
 *
 * A daily Artisan command evaluates all active triggers across all tenants
 * and writes SmartTriggerDraft records that admins review in their AI Inbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smart_triggers', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            $table->string('name');

            $table->enum('trigger_type', [
                'absence_streak',   // N consecutive absences
                'fee_overdue',      // fee unpaid N days past due
                'attendance_low',   // monthly attendance < N%
            ]);

            // JSON condition snapshot per trigger_type:
            //   absence_streak  → {"consecutive_days": 3}
            //   fee_overdue     → {"days_overdue": 7}
            //   attendance_low  → {"threshold_pct": 75}
            $table->json('conditions');

            $table->enum('message_channel', ['sms', 'email', 'both'])->default('sms');
            $table->enum('message_tone', ['gentle', 'formal', 'urgent'])->default('gentle');

            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('smart_triggers');
    }
};
