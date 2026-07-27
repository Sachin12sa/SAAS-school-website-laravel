<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Performance: the users table is filtered by user_type, is_delete and class_id
 * on nearly every request (student/staff lists, dashboard counts, attendance,
 * fees) but had no index covering them — so those queries scanned the whole
 * tenant's users. These two composite indexes make them index lookups.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! $this->indexExists('users', 'users_tenant_type_delete_idx')) {
                $table->index(['tenant_id', 'user_type', 'is_delete'], 'users_tenant_type_delete_idx');
            }
            if (! $this->indexExists('users', 'users_tenant_class_idx')) {
                $table->index(['tenant_id', 'class_id'], 'users_tenant_class_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['users_tenant_type_delete_idx', 'users_tenant_class_idx'] as $idx) {
                if ($this->indexExists('users', $idx)) {
                    $table->dropIndex($idx);
                }
            }
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        return ! empty(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index]));
    }
};
