<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stores browser Web Push subscriptions (VAPID).
 * One row per device per user — a user on 3 devices = 3 rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->text('endpoint');                    // browser push endpoint URL
            $table->string('endpoint_hash', 64)->nullable(); // SHA-256 of endpoint for unique index
            $table->string('public_key')->nullable();    // p256dh key
            $table->string('auth_token')->nullable();    // auth secret
            $table->string('user_agent')->nullable();    // browser info for debugging
            $table->dateTime('last_used_at')->nullable();
            $table->timestamps();

            // Prevent duplicate subscriptions for the same endpoint (use hash — TEXT can't be indexed)
            $table->unique(['tenant_id', 'user_id', 'endpoint_hash'], 'push_sub_unique');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
