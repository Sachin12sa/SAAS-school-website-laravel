<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the assign_class_teachers table.
 * Also adds tenant_id if table already existed without it (safe re-run).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assign_class_teachers')) {
            Schema::create('assign_class_teachers', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable()->index();
                $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained('class_sections')->nullOnDelete();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->tinyInteger('status')->default(0);   // 0 = active, 1 = inactive
                $table->tinyInteger('is_delete')->default(0);
                $table->timestamps();

                $table->index(['tenant_id', 'teacher_id'], 'act_tenant_teacher_idx');
                $table->index(['tenant_id', 'class_id', 'section_id'], 'act_tenant_class_section_idx');
            });
        } else {
            // Table exists but may be missing tenant_id (legacy)
            if (! Schema::hasColumn('assign_class_teachers', 'tenant_id')) {
                Schema::table('assign_class_teachers', function (Blueprint $table) {
                    $table->string('tenant_id')->nullable()->index()->after('id');
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assign_class_teachers');
    }
};
