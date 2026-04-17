<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impersonation_logs', function (Blueprint $table) {
            $table->id();

            // Who did it
            $table->unsignedBigInteger('super_admin_id');
            $table->string('super_admin_name');

            // Which school was accessed
            $table->string('tenant_id');
            $table->string('tenant_name');

            // Which school admin account was logged into
            $table->unsignedBigInteger('impersonated_user_id')->nullable();
            $table->string('impersonated_user_name')->nullable();

            // Why (mandatory reason provided at entry)
            $table->string('reason');

            // Network context
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            // Session lifecycle
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable(); // computed on exit

            $table->foreign('super_admin_id')
                  ->references('id')
                  ->on('admins')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impersonation_logs');
    }
};
