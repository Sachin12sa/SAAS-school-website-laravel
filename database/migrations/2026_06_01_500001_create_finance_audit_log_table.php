<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_audit_log', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);

            // Who
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 100)->nullable();
            $table->string('actor_role', 30)->nullable();

            // What
            $table->string('action', 40);          // invoice_published, payment_collected, etc.
            $table->string('entity_type', 40);     // invoice, payment, credit_note, etc.
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('entity_ref_no', 60)->nullable();  // INV-2026-00001
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->decimal('amount', 12, 2)->nullable();

            // Contextual
            $table->unsignedBigInteger('student_id')->nullable();
            $table->string('student_name', 100)->nullable();

            // When — dual calendar
            $table->dateTime('ad_timestamp');
            $table->string('bs_display', 30)->nullable(); // pre-computed e.g. "2083 Jestha 19"

            // Security
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();

            // Metadata
            $table->json('metadata')->nullable();

            // ONLY created_at — this log is append-only, no updated_at
            $table->timestamp('created_at')->useCurrent();

            // Indexes for fast filtering
            $table->index(['tenant_id', 'entity_type', 'entity_id'], 'fal_entity');
            $table->index(['tenant_id', 'actor_id'], 'fal_actor');
            $table->index(['tenant_id', 'student_id'], 'fal_student');
            $table->index(['tenant_id', 'action'], 'fal_action');
            $table->index(['tenant_id', 'ad_timestamp'], 'fal_timestamp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_audit_log');
    }
};
