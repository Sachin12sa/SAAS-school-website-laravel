<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('programs') || DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE `programs` MODIFY COLUMN `degree_level` ENUM('bachelor','master','phd','diploma','plus_two') NOT NULL DEFAULT 'bachelor'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('programs') || DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE `programs` MODIFY COLUMN `degree_level` ENUM('bachelor','master','phd','diploma') NOT NULL DEFAULT 'bachelor'");
    }
};
