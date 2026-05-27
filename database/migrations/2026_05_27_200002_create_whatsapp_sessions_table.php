<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WhatsApp Sessions — conversation state for the WhatsApp Bot.
 *
 * When a parent texts the school's WhatsApp number, the webhook looks up
 * (or creates) their session here and passes the last 6 turns of history
 * to Groq so responses feel contextual, not stateless.
 *
 * Sessions older than 24 hours of inactivity are functionally "cold"
 * (history still loads but feels like a new conversation to the user).
 * A scheduled prune command can delete sessions older than 30 days.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            // The caller's WhatsApp phone number (E.164 format: +977XXXXXXXXXX)
            $table->string('phone_number');

            // Linked parent user (null if phone not matched to any user)
            $table->unsignedBigInteger('parent_id')->nullable();

            // Last 6 turns of conversation — [{role:user|assistant, content:...}, ...]
            $table->json('history')->nullable();

            $table->dateTime('last_message_at')->nullable();

            $table->timestamps();

            $table->index(['tenant_id', 'phone_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_sessions');
    }
};
