<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impersonation_requests', function (Blueprint $table) {
            $table->id();

            // Who is asking for help
            $table->string('tenant_id');
            $table->string('tenant_name');
            $table->unsignedBigInteger('requested_by_user_id');
            $table->string('requested_by_name');

            // What the issue is
            $table->string('issue_title');
            $table->text('issue_description');

            // Lifecycle
            // pending → approved (super admin enters) OR rejected
            // approved → completed (super admin exits)
            // pending → expired (nobody acted within 24h)
            $table->enum('status', ['pending', 'approved', 'rejected', 'completed', 'expired'])
                  ->default('pending');

            // Who handled it and when
            $table->unsignedBigInteger('handled_by_admin_id')->nullable();
            $table->string('handled_by_admin_name')->nullable();
            $table->timestamp('handled_at')->nullable();

            // Rejection note (optional, sent back to school admin)
            $table->text('rejection_note')->nullable();

            // Links to the actual session log once approved
            $table->unsignedBigInteger('impersonation_log_id')->nullable();

            // Auto-expire after 24 hours if not acted on
            $table->timestamp('expires_at')->useCurrent();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impersonation_requests');
    }
};
