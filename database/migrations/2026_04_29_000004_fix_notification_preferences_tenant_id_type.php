<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notification_preferences')) {
            return;
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->dropUnique('notif_pref_tenant_user_category_unique');
            $table->dropIndex(['tenant_id']);
        });

        DB::statement('ALTER TABLE notification_preferences MODIFY tenant_id VARCHAR(255) NULL');

        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->index('tenant_id');
            $table->unique(['tenant_id', 'user_id', 'category'], 'notif_pref_tenant_user_category_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('notification_preferences')) {
            return;
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->dropUnique('notif_pref_tenant_user_category_unique');
            $table->dropIndex(['tenant_id']);
        });

        DB::statement('ALTER TABLE notification_preferences MODIFY tenant_id BIGINT UNSIGNED NULL');

        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->index('tenant_id');
            $table->unique(['tenant_id', 'user_id', 'category'], 'notif_pref_tenant_user_category_unique');
        });
    }
};
