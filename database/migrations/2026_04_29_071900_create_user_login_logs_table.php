<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_login_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedTinyInteger('user_type')->nullable()->index();
            $table->string('role_label', 40)->nullable();
            $table->string('user_name')->nullable();
            $table->string('email')->nullable();
            $table->string('username')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('browser')->nullable();
            $table->string('platform')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('login_at')->index();
            $table->timestamps();

            $table->index(['tenant_id', 'user_type', 'login_at'], 'login_logs_tenant_role_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_login_logs');
    }
};
