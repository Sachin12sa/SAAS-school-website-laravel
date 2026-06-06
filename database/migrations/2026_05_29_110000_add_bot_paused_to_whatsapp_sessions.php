<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds bot_paused_until to whatsapp_sessions.
 *
 * When an admin replies manually to a WhatsApp message from the portal,
 * this timestamp is set to now() + 2 hours so the bot stays silent
 * and does not interrupt the human-handled conversation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_sessions', function (Blueprint $table) {
            $table->dateTime('bot_paused_until')->nullable()->after('last_message_at');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_sessions', function (Blueprint $table) {
            $table->dropColumn('bot_paused_until');
        });
    }
};
