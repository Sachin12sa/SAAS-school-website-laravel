<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Merge accountant (5) and librarian (6) into employee (2)
        DB::statement("UPDATE users SET user_type = 2 WHERE user_type IN (5, 6)");

        // Drop the role column if it exists (replaced by designation)
        $cols = DB::select("SHOW COLUMNS FROM users LIKE 'role'");
        if (!empty($cols)) {
            DB::statement("ALTER TABLE users DROP COLUMN role");
        }
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users ADD COLUMN role VARCHAR(100) NULL DEFAULT NULL AFTER user_type");
    }
};
