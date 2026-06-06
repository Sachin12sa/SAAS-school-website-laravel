<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_positions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('exam_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('section_id')->nullable();

            $table->decimal('total_obtained', 8, 2)->default(0);
            $table->decimal('total_full_marks', 8, 2)->default(0);
            $table->decimal('percentage', 6, 2)->default(0);
            $table->decimal('gpa', 4, 2)->nullable();
            $table->string('overall_grade', 5)->nullable();

            $table->unsignedSmallInteger('class_rank')->nullable();   // rank within whole class
            $table->unsignedSmallInteger('section_rank')->nullable(); // rank within section
            $table->boolean('is_pass')->default(false);
            $table->boolean('is_absent')->default(false);           // absent from any subject
            $table->unsignedSmallInteger('absent_subjects')->default(0);
            $table->unsignedSmallInteger('failed_subjects')->default(0);
            $table->json('subject_results')->nullable();             // per-subject snapshot

            $table->timestamps();

            $table->unique(['tenant_id', 'exam_id', 'student_id'], 'exam_positions_unique');
            $table->index(['tenant_id', 'exam_id', 'class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_positions');
    }
};
