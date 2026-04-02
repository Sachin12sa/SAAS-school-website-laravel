<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};