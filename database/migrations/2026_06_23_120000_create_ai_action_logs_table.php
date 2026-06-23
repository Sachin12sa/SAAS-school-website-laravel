<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit trail for every AI tool/action invocation (Phase 1 of the autonomous
 * action layer). EVERY call through AiToolRegistry — allowed, denied, or errored
 * — is recorded here. This is the accountability spine for AI autonomy: nothing
 * the AI does is invisible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_action_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();   // ULID, like every tenant table
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('tool', 100)->index();    // tool name invoked
            $table->json('arguments')->nullable();   // args the AI passed
            $table->boolean('is_write')->default(false); // did the tool mutate data?
            $table->string('status', 20)->index();   // success | denied | error | unknown_tool
            $table->text('error')->nullable();       // failure detail, if any
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_action_logs');
    }
};
