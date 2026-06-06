<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a per-user "last read notifications at" timestamp.
 *
 * When the Flutter app opens the Notifications screen it POSTs to
 * /api/v1/notifications/mark-read, which stamps this column.
 * Any notice published AFTER this timestamp is shown as unread (badge).
 *
 * Single column on users — avoids a separate join table and keeps
 * unread-count queries to a single WHERE clause.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('notifications_last_read_at')
                  ->nullable()
                  ->after('fcm_token')
                  ->comment('Last time the user opened the notifications screen (mobile badge reset).');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notifications_last_read_at');
        });
    }
};
