<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fix: class_sections had a unique key on (class_id, name) without tenant_id.
 *
 * In a multi-tenant single-database setup this is technically safe (auto-increment
 * class_ids are globally unique), BUT it ignores soft-deletes: if a section is
 * soft-deleted (is_delete=1) and someone tries to recreate it with the same name,
 * the application-level check passes (no non-deleted duplicate found) but the DB
 * throws a 1062 Duplicate entry error — section silently not created.
 *
 * Fix: drop the old 2-column unique key and replace with a 3-column one that
 * includes tenant_id, correctly scoping the constraint per school and allowing
 * soft-deleted records to be recreated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sections', function (Blueprint $table) {
            // MySQL requires an index starting with class_id for the FK on classes.id.
            // The old unique key (class_id, name) was serving as that index.
            // We must add a plain class_id index BEFORE dropping it so MySQL
            // doesn't complain "needed in a foreign key constraint".
            $table->index('class_id', 'class_sections_class_id_index');

            // Drop the old (class_id, name) unique constraint
            $table->dropUnique('class_sections_class_id_name_unique');

            // Add tenant-scoped unique constraint:
            // (tenant_id, class_id, name) — one section name per class per school
            $table->unique(['tenant_id', 'class_id', 'name'], 'class_sections_tenant_class_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('class_sections', function (Blueprint $table) {
            $table->dropUnique('class_sections_tenant_class_name_unique');
            $table->unique(['class_id', 'name'], 'class_sections_class_id_name_unique');
            $table->dropIndex('class_sections_class_id_index');
        });
    }
};
