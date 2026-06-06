<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'tenant_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('tenant_id')->after('id');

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
        // The base users migration now owns tenant_id for fresh installs.
        // Keep this rollback non-destructive so it does not remove that column.
    }
};
