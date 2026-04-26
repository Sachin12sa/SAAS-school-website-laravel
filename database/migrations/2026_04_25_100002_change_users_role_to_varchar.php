<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Superseded by 2026_04_25_100010_simplify_user_types which drops the role column entirely.
// This migration is kept as a no-op to preserve the migration history order.
return new class extends Migration
{
    public function up(): void
    {
        $cols = DB::select("SHOW COLUMNS FROM users LIKE 'role'");
        if (!empty($cols)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(100) NULL DEFAULT NULL");
        }
    }

    public function down(): void
    {
        // No-op: role column management is handled by 2026_04_25_100010
    }
};
