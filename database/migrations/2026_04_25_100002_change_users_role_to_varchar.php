<?php

use Illuminate\Database\Migrations\Migration;
// Superseded by 2026_04_25_100010_simplify_user_types which drops the role column entirely.
// This migration is kept as a no-op to preserve the migration history order.
return new class extends Migration
{
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        // No-op: role column management is handled by 2026_04_25_100010
    }
};
