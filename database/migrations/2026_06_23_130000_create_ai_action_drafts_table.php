<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Human-in-the-loop queue for AI WRITE actions (Phase 3).
 *
 * When the AI wants to perform a mutating tool, it does NOT execute — it files a
 * pending draft here. An admin approves (then it runs through AiToolRegistry and
 * is audited in ai_action_logs) or rejects. This is the consent gate that lets
 * the system act autonomously without ever mutating data unsupervised.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_action_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('requested_by')->nullable()->index(); // session user the AI acted for
            $table->string('tool', 100);
            $table->json('arguments')->nullable();
            $table->string('summary', 255)->nullable(); // human-readable description for the inbox
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->unsignedBigInteger('decided_by')->nullable(); // admin who approved/rejected
            $table->dateTime('decided_at')->nullable();
            $table->json('result')->nullable();   // execution result on approval
            $table->text('error')->nullable();    // execution error, if any
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_action_drafts');
    }
};
