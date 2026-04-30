<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            if (!Schema::hasColumn('calendar_events', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('color');
            }

            if (!Schema::hasColumn('calendar_events', 'is_system_generated')) {
                $table->boolean('is_system_generated')->default(false)->index()->after('is_recurring');
            }
        });
    }

    public function down(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            if (Schema::hasColumn('calendar_events', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }

            if (Schema::hasColumn('calendar_events', 'is_system_generated')) {
                $table->dropColumn('is_system_generated');
            }
        });
    }
};
