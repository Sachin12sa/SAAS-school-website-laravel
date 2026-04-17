<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_sliders', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('title')->nullable();
            $table->string('btn_text_1')->nullable();
            $table->string('btn_url_1')->nullable();
            $table->string('btn_text_2')->nullable();
            $table->string('btn_url_2')->nullable();
            $table->text('description')->nullable();
            $table->enum('position', ['left', 'right'])->default('left');
            $table->string('photo')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_sliders');
    }
};
