<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->unsignedBigInteger('menu_id')->nullable()->after('tenant_id');
            $table->string('banner_photo')->nullable()->after('is_visible');
            $table->string('url')->nullable()->after('slug'); // computed/custom URL display

            $table->foreign('menu_id')->references('id')->on('cms_menus')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropForeign(['menu_id']);
            $table->dropColumn(['menu_id', 'banner_photo', 'url']);
        });
    }
};
