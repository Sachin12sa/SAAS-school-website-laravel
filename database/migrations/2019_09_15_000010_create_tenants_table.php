<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->string('id')->primary();           // UUID — auto-generated
            $table->string('name');                    // "Green Valley School"
            $table->string('email')->unique();         // admin@greenvalley.com
            $table->string('subdomain')->unique();     // "greenvalley"
            $table->string('plan')->default('trial'); // trial | basic | pro
            $table->string('status')->default('active'); // active | suspended
            $table->json('data')->nullable();          // extra key/value store
            $table->timestamps();
        });

        // users.tenant_id FK lives here (not in create_users_table) because
        // users is migrated before tenants exists on a fresh install.
        // Guarded: long-standing databases already have this constraint.
        $fkExists = DB::selectOne(
            'SELECT 1 AS found
               FROM information_schema.TABLE_CONSTRAINTS
              WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = "users"
                AND CONSTRAINT_NAME = "users_tenant_id_foreign"
                AND CONSTRAINT_TYPE = "FOREIGN KEY"'
        );

        if (! $fkExists) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('tenant_id')
                      ->references('id')
                      ->on('tenants')
                      ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropForeign(['tenant_id']));
        Schema::dropIfExists('tenants');
    }
};