<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['admin', 'editor', 'viewer'])
                      ->default('viewer')
                      ->after('password');
            }

            if (! Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar')
                      ->nullable()
                      ->after('role');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The base users migration now owns these columns for fresh installs.
        // Keep this rollback non-destructive so it does not remove them.
    }
};
