<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Scope hero sliders to a page so ANY page hero (not just home) can be a
 * multi-slide carousel. Existing sliders are the home hero, so backfill 'home'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_sliders', function (Blueprint $table) {
            $table->string('page_slug')->default('home')->after('tenant_id')->index();
        });

        DB::table('cms_sliders')->update(['page_slug' => 'home']);
    }

    public function down(): void
    {
        Schema::table('cms_sliders', function (Blueprint $table) {
            $table->dropColumn('page_slug');
        });
    }
};
