<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 1. Add the column if it doesn't exist
            if (!Schema::hasColumn('users', 'tenant_id')) {
                $table->string('tenant_id')->after('id');
            }

            // 2. Add the unique constraint and foreign key
            $table->unique(['tenant_id', 'email']);
            $table->foreign('tenant_id')
                  ->references('id')
                  ->on('tenants')
                  ->cascadeOnDelete();
            
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Drop constraints first
            $table->dropForeign(['tenant_id']);
            $table->dropUnique(['tenant_id', 'email']);
            $table->dropIndex(['tenant_id']);
            
            // Then drop the column
            $table->dropColumn('tenant_id');
        });
    }
};