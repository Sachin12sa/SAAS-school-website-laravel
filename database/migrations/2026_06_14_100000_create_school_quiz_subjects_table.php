<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which OPTIONAL / LOCAL quiz subjects a school teaches, per grade.
     * Core subjects are always available and are NOT stored here — only the
     * opt-in subjects a school chooses for a given grade get a row.
     */
    public function up(): void
    {
        Schema::create('school_quiz_subjects', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedTinyInteger('grade');      // quiz grade / class level 1-10
            $table->unsignedInteger('subject_id');     // master-bank subject id
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['tenant_id', 'grade', 'subject_id'], 'school_quiz_subject_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_quiz_subjects');
    }
};
