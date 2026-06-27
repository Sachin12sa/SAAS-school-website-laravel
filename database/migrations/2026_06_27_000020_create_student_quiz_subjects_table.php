<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_quiz_subjects')) {
            return;
        }

        Schema::create('student_quiz_subjects', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->unsignedInteger('subject_id');
            $table->timestamps();

            $table->unique(['tenant_id', 'student_id', 'subject_id'], 'student_quiz_subject_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_quiz_subjects');
    }
};
