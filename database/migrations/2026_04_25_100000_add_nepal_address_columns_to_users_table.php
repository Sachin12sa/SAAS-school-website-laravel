<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'perm_province')) {
                $table->string('perm_province')->nullable();
            }
            if (!Schema::hasColumn('users', 'perm_district')) {
                $table->string('perm_district')->nullable();
            }
            if (!Schema::hasColumn('users', 'perm_municipality')) {
                $table->string('perm_municipality')->nullable();
            }
            if (!Schema::hasColumn('users', 'perm_address')) {
                $table->string('perm_address')->nullable();
            }
            if (!Schema::hasColumn('users', 'temp_province')) {
                $table->string('temp_province')->nullable();
            }
            if (!Schema::hasColumn('users', 'temp_district')) {
                $table->string('temp_district')->nullable();
            }
            if (!Schema::hasColumn('users', 'temp_municipality')) {
                $table->string('temp_municipality')->nullable();
            }
            if (!Schema::hasColumn('users', 'temp_address')) {
                $table->string('temp_address')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = [
                'perm_province', 'perm_district', 'perm_municipality', 'perm_address',
                'temp_province', 'temp_district', 'temp_municipality', 'temp_address',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
