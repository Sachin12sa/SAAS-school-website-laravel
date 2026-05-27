<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rename users.designation → users.staff_role
 *
 * WHY: The "designation" string column (stores role codes like "teacher", "principal")
 * conflicts with the User::designation() Eloquent relationship that points to the
 * Designations table. Laravel's getAttribute() always resolves the column value first,
 * making $user->designation always return the string, never the related model.
 *
 * Renaming the column to "staff_role" eliminates the naming conflict so the relationship
 * works correctly everywhere without any code workarounds.
 *
 * The "staff_role" column drives mobile-app dashboard routing.
 * Valid values: principal | vice_principal | teacher | librarian |
 *               accountant | receptionist | cooking_staff | other_staff
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('designation', 'staff_role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('staff_role', 'designation');
        });
    }
};
