<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Small eyebrow badge on text-card popups (e.g. "Limited Offer", "Notice"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_popups', function (Blueprint $table) {
            $table->string('badge', 80)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('landing_popups', function (Blueprint $table) {
            $table->dropColumn('badge');
        });
    }
};
