<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_chapters', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->nullable()->index();
            $table->unsignedBigInteger('class_id')->index();
            $table->unsignedBigInteger('subject_id')->index();
            $table->string('name');
            $table->string('slug', 180);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status')->default('active')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'class_id', 'subject_id', 'slug'], 'quiz_chapters_unique');
            $table->index(['class_id', 'subject_id', 'status'], 'quiz_chapters_lookup_idx');
        });

        Schema::create('quiz_topics', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 64)->nullable()->index();
            $table->foreignId('chapter_id')->nullable()->constrained('quiz_chapters')->nullOnDelete();
            $table->unsignedBigInteger('class_id')->index();
            $table->unsignedBigInteger('subject_id')->index();
            $table->string('name');
            $table->string('slug', 180);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status')->default('active')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'class_id', 'subject_id', 'chapter_id', 'slug'], 'quiz_topics_unique');
            $table->index(['chapter_id', 'status'], 'quiz_topics_chapter_idx');
            $table->index(['class_id', 'subject_id', 'status'], 'quiz_topics_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_topics');
        Schema::dropIfExists('quiz_chapters');
    }
};
