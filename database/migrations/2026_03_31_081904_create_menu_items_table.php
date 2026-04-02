<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $table->string('tenant_id');
            $table->string('title');
            $table->string('url');
            $table->enum('target', ['_self', '_blank'])->default('_self');
            $table->unsignedBigInteger('parent_id')->nullable(); // for dropdown nesting
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('menu_items')->nullOnDelete();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'menu_id']);
        });
    }

    public function down(): void { Schema::dropIfExists('menu_items'); }
};
