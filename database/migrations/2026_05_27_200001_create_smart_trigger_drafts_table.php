<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Smart Trigger Drafts — AI-drafted messages waiting for admin review.
 *
 * Each draft is created by the EvaluateSmartTriggers command when a trigger
 * condition is met. Admins see all pending drafts in the "AI Inbox", can
 * edit the message, then click Send (fires SmsGateway) or Dismiss.
 *
 * Deduplication: only one pending/sent draft per trigger+student per 7 days.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smart_trigger_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            $table->foreignId('trigger_id')
                ->constrained('smart_triggers')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('parent_id')->nullable();

            $table->string('recipient_name');
            $table->string('recipient_phone')->nullable();

            $table->text('drafted_message');
            $table->enum('channel', ['sms', 'email', 'both'])->default('sms');

            $table->enum('status', ['pending', 'sent', 'dismissed', 'failed'])->default('pending');

            // Context snapshot used when drafting — e.g.
            //   {"absent_dates": ["2026-05-20","2026-05-21","2026-05-22"], "days": 3}
            //   {"due_date": "2026-05-10", "amount": 4500, "days_overdue": 10}
            //   {"month_pct": 68, "threshold_pct": 75, "present": 14, "total": 20}
            $table->json('trigger_data')->nullable();

            $table->dateTime('sent_at')->nullable();
            $table->dateTime('dismissed_at')->nullable();

            $table->timestamps();

            // Fast lookups for the inbox page
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'trigger_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('smart_trigger_drafts');
    }
};
