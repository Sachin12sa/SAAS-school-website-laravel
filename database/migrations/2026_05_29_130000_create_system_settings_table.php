<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Central system_settings table.
 *
 * Stores super-admin-level key-value configuration that must survive
 * server restarts (unlike Cache::forever which is lost on Redis flush).
 *
 * Currently used for:
 *   - ai_credit_budgets  → JSON map of plan slug → daily credit limit override
 *
 * NOT tenant-scoped — these are global SaaS platform settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
