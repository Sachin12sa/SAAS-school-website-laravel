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
        if (! Schema::hasTable('academic_sessions')) {
            return;
        }

        Schema::table('academic_sessions', function (Blueprint $table) {
            if (Schema::hasIndex('academic_sessions', 'academic_sessions_tenant_id_unique')) {
                $table->dropUnique(['tenant_id']);
            }

            if (! Schema::hasIndex('academic_sessions', 'academic_sessions_tenant_id_index')) {
                $table->index('tenant_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
