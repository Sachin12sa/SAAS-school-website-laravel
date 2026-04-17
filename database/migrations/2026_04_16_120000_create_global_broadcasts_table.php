<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Global Broadcasts — super admin sends platform-wide notices that appear
 * as a banner inside EVERY tenant's SMS admin panel.
 *
 * This table lives in the CENTRAL (main) database and is NOT tenant-scoped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('global_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('message');
            $table->enum('severity', ['info', 'warning', 'danger'])->default('info');
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable(); // admin user id
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('global_broadcasts');
    }
};
