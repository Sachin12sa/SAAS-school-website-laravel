<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notice_boards', function (Blueprint $table) {
            // Stores JSON array of program IDs for HE-targeted notices.
            // null = all recipients (no program filter)
            if (! Schema::hasColumn('notice_boards', 'target_programs')) {
                $table->json('target_programs')->nullable()->after('message');
            }
        });
    }

    public function down(): void
    {
        Schema::table('notice_boards', function (Blueprint $table) {
            if (Schema::hasColumn('notice_boards', 'target_programs')) {
                $table->dropColumn('target_programs');
            }
        });
    }
};
