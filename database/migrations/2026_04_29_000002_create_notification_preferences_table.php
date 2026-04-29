<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 60);
            $table->boolean('database_enabled')->default(true);
            $table->boolean('mail_enabled')->default(false);
            $table->boolean('sms_enabled')->default(false);
            $table->boolean('digest_enabled')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id', 'category'], 'notif_pref_tenant_user_category_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
