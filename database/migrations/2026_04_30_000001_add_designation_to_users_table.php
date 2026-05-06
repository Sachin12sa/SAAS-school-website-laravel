<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add designation column to users table.
     *
     * All employees (user_type = 2) share this table.
     * The designation field drives mobile app dashboard routing.
     *
     * Valid values:
     *   principal | vice_principal | teacher | librarian
     *   accountant | receptionist | cooking_staff | other_staff
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('designation', 50)
                  ->nullable()
                  ->after('user_type')
                  ->comment('Employee sub-role: principal, vice_principal, teacher, librarian, accountant, receptionist, cooking_staff, other_staff');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('designation');
        });
    }
};
