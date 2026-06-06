<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Activity / Download Audit Log
 * Tracks sensitive operations: exports, prints, bulk deletes, sensitive data views.
 * Separate from user_login_logs which tracks authentication events only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->tinyInteger('user_type')->nullable();
            $table->string('role_label', 60)->nullable();
            $table->string('user_name', 200)->nullable();

            // What happened
            $table->string('action', 80)->index()
                ->comment('export | download | print | view_sensitive | bulk_delete | login | logout');
            $table->string('subject_type', 80)->nullable()
                ->comment('students | employees | parents | fees | attendance | report_card | id_card | payslip');
            $table->unsignedBigInteger('subject_id')->nullable()
                ->comment('nullable — bulk exports have no single record ID');

            // Human-readable description
            $table->string('description', 500)->nullable()
                ->comment('e.g. "Exported 142 students as Excel (filtered: Grade 10, Section B)"');

            // Request context
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('method', 10)->nullable();  // GET/POST
            $table->string('url', 500)->nullable();

            // Extra structured data (filters, row counts, file format, etc.)
            $table->json('extra')->nullable();

            // Use dateTime not timestamp — CLAUDE.md rule
            $table->dateTime('created_at')->index();

            // Indexes for the query patterns
            $table->index(['tenant_id', 'action', 'created_at'], 'al_tenant_action_date_idx');
            $table->index(['tenant_id', 'user_id', 'created_at'], 'al_tenant_user_date_idx');
            $table->index(['tenant_id', 'subject_type', 'created_at'], 'al_tenant_subject_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
