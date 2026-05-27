<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every AI output is stored here as a draft pending human approval.
 *
 * Core principle: AI suggests → admin approves → system acts.
 * The system NEVER acts directly on AI output — it always passes through this table.
 *
 * Status flow:
 *   generating → pending → approved → published / sent
 *                       → rejected
 *   pending → expired  (if not acted on within TTL)
 *
 * Uses dateTime()->nullable() not timestamp()->nullable() — project rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_generated_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('user_id')->comment('who requested the draft');

            // Classification
            $table->string('feature_key')->comment('e.g. ai_notices — matches AIFeatures constant');
            $table->string('draft_type')->comment('same as feature_key for now; reserved for sub-types later');
            $table->string('title')->nullable()->comment('short human-readable label for the draft list');

            // What was sent to AI and what came back
            $table->json('prompt_context')->comment('safe context logged — no raw PII, only IDs and aggregates');
            $table->longText('generated_content')->comment('full AI output');

            // Approval workflow
            $table->enum('status', [
                'generating',   // queued job in progress
                'pending',      // ready for admin review
                'approved',     // admin approved — triggers DraftApproved event
                'rejected',     // admin rejected
                'published',    // content was published (e.g. notice went live)
                'sent',         // content was sent (e.g. SMS dispatched)
                'expired',      // not acted on within TTL
            ])->default('pending');

            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();    // dateTime not timestamp

            // Link back to the usage log for cost tracing
            $table->unsignedBigInteger('ai_usage_log_id')->nullable();

            $table->timestamps();   // created_at, updated_at — draft can be updated

            // Indexes for admin dashboard queries
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'feature_key', 'status']);
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generated_drafts');
    }
};
