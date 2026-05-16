<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Canonical tenant portal roles:
     *   1 = School Admin
     *   2 = Staff (teachers, librarians, accountants, etc.) — permissions via Designation
     *
     * Legacy types 5 (accountant) and 6 (librarian) are merged into 2.
     * Idempotent if an earlier migration already performed the same UPDATE.
     */
    public function up(): void
    {
        DB::statement('UPDATE users SET user_type = 2 WHERE user_type IN (5, 6)');
    }

    public function down(): void
    {
        // Cannot restore which users were 5 vs 6 without external data.
    }
};
