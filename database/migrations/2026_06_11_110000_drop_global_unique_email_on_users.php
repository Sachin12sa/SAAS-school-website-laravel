<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The users table carried Laravel's default GLOBAL unique index on email
     * (`users_email_unique`) on top of the correct per-tenant composite
     * (`users_tenant_id_email_unique`). The global one meant an email could
     * exist in only one school across the whole system — so two schools could
     * never share an admin/parent email, and tenant provisioning failed
     * half-way (creating the tenant, then erroring on the admin user). Drop
     * the global index; keep per-tenant uniqueness.
     */
    public function up(): void
    {
        if ($this->hasIndex('users', 'users_email_unique')) {
            Schema::table('users', function ($table) {
                $table->dropUnique('users_email_unique');
            });
        }
    }

    public function down(): void
    {
        if (! $this->hasIndex('users', 'users_email_unique')) {
            Schema::table('users', function ($table) {
                $table->unique('email', 'users_email_unique');
            });
        }
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(DB::select("SHOW INDEX FROM {$table}"))
            ->contains(fn ($row) => $row->Key_name === $index);
    }
};
