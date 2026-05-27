<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable audit log — every AI call is written here.
 * Used for: cost tracking, abuse detection, Super Admin billing dashboard.
 *
 * No updated_at — logs are never modified after creation.
 * Uses dateTime('created_at') not timestamps() — project rule: no nullable timestamp().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('user_id')->nullable()->comment('null if triggered by a queued job');

            // What was called
            $table->string('feature_key')->comment('e.g. ai_notices, ai_copilot');
            $table->string('provider')->comment('claude, openai');
            $table->string('model')->comment('e.g. claude-sonnet-4-6, gpt-4o');

            // Token usage + cost
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->decimal('estimated_cost', 10, 6)->default(0)->comment('USD');

            // Performance + result
            $table->unsignedInteger('duration_ms')->nullable();
            $table->enum('status', ['success', 'failed', 'limit_exceeded'])->default('success');
            $table->text('error_message')->nullable();

            // Single timestamp — immutable log entry
            $table->dateTime('created_at')->comment('dateTime not timestamp — MySQL 8 strict mode rule');

            // Indexes for dashboard queries
            $table->index(['tenant_id', 'created_at']);
            $table->index(['tenant_id', 'status', 'created_at']);
            $table->index(['feature_key', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_logs');
    }
};
