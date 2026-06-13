<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `users.username` carried a GLOBAL unique index (users_username_unique),
     * so a username like "e1001" could exist on only one school system-wide.
     * Every tenant's seeder / importer generates its own e####, t####, s####
     * sequences, so the second school to use "e1001" failed with a duplicate
     * (this broke staff CSV import on a fresh school). The app already enforces
     * per-tenant uniqueness (EmployeeController), so scope the index to the
     * tenant: drop the global one, add (tenant_id, username).
     */
    public function up(): void
    {
        if ($this->hasIndex('users', 'users_username_unique')) {
            Schema::table('users', function ($table) {
                $table->dropUnique('users_username_unique');
            });
        }

        if (! $this->hasIndex('users', 'users_tenant_id_username_unique')) {
            Schema::table('users', function ($table) {
                $table->unique(['tenant_id', 'username'], 'users_tenant_id_username_unique');
            });
        }
    }

    public function down(): void
    {
        if ($this->hasIndex('users', 'users_tenant_id_username_unique')) {
            Schema::table('users', function ($table) {
                $table->dropUnique('users_tenant_id_username_unique');
            });
        }
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(DB::select("SHOW INDEX FROM {$table}"))
            ->contains(fn ($row) => $row->Key_name === $index);
    }
};
