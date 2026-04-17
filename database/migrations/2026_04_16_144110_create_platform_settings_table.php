<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Seed default settings
        DB::table('platform_settings')->insert([
            ['key' => 'auto_approve_subscription', 'value' => 'yes', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'google_captcha_status',     'value' => 'disable', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'offline_payments',          'value' => 'enabled', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'expired_alert',             'value' => 'yes', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'expired_alert_days',        'value' => '7', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'expired_reminder_message',  'value' => 'Your school subscription will expire in {days} days.', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'expired_message',           'value' => 'Your school subscription has already expired. Please renew the subscription.', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'site_title',                'value' => 'VidyaSetu — Bridge of Education', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'meta_keywords',             'value' => 'School management, SaaS, School system', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'meta_description',          'value' => '', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'google_analytics',          'value' => '', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};