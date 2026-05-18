<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds push_enabled (FCM / mobile push) to notification_preferences.
 *
 * Enabled by default for attendance and emergency categories
 * (the most time-sensitive alerts). All other categories default to false.
 *
 * After running this migration, the FcmChannel will route push notifications
 * based on this preference + whether the user has an fcm_token stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->boolean('push_enabled')->default(false)->after('sms_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->dropColumn('push_enabled');
        });
    }
};
