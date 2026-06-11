<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            // Which module this batch imports into: students (legacy default),
            // staff, parents, books, classes
            $table->string('entity_type', 30)->default('students')->after('status');
            // IDs of rows created by this batch — used for rollback of
            // non-student entities (students use users.import_batch_id)
            $table->json('created_ids')->nullable()->after('entity_type');
        });
    }

    public function down(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->dropColumn(['entity_type', 'created_ids']);
        });
    }
};
