<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `programs` MODIFY COLUMN `degree_level` ENUM('bachelor','master','phd','diploma','plus_two') NOT NULL DEFAULT 'bachelor'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `programs` MODIFY COLUMN `degree_level` ENUM('bachelor','master','phd','diploma') NOT NULL DEFAULT 'bachelor'");
    }
};
