<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_menus', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->enum('menu_type', ['system', 'custom'])->default('system');
            $table->string('title');
            $table->integer('position')->default(0);
            $table->boolean('publish')->default(true);
            $table->boolean('target_new_window')->default(false);
            $table->boolean('is_external')->default(false);
            $table->string('external_link')->nullable();
            $table->string('route_name')->nullable(); // for system menus e.g. 'home','teachers'
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('parent_id')->references('id')->on('cms_menus')->nullOnDelete();
            $table->index(['tenant_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_menus');
    }
};
