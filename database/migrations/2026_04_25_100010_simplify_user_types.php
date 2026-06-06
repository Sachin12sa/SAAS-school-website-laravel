<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Merge accountant (5) and librarian (6) into employee (2)
        DB::statement("UPDATE users SET user_type = 2 WHERE user_type IN (5, 6)");

        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function ($table) {
                $table->dropColumn('role');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function ($table) {
                $table->string('role', 100)->nullable()->after('user_type');
            });
        }
    }
};
