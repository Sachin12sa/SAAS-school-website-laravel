<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assign_class_teachers')) {
            return; // already exists, skip
        }

        Schema::create('assign_class_teachers', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('section_id')->nullable();
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->tinyInteger('status')->default(0);    // 0 = active
            $table->tinyInteger('is_delete')->default(0); // 0 = not deleted
            $table->timestamps();

            $table->foreign('class_id')->references('id')->on('classes')->cascadeOnDelete();
            $table->foreign('section_id')->references('id')->on('class_sections')->nullOnDelete();
            $table->foreign('teacher_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

            $table->index(['tenant_id', 'teacher_id'], 'act_tenant_teacher_idx');
            $table->index(['tenant_id', 'class_id', 'section_id'], 'act_tenant_class_section_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assign_class_teachers');
    }
};
