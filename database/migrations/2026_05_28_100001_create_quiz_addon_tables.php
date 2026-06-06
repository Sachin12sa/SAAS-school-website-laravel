<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->unsignedBigInteger('class_id')->index();
            $table->unsignedBigInteger('subject_id')->index();
            $table->unsignedBigInteger('chapter_id')->nullable()->index();
            $table->unsignedBigInteger('topic_id')->nullable()->index();
            $table->unsignedTinyInteger('difficulty_score')->index();
            $table->string('question_type')->default('mcq');
            $table->text('question_text');
            $table->longText('question_html')->nullable();
            $table->json('options_json');
            $table->json('correct_answer_json');
            $table->text('explanation')->nullable();
            $table->text('hint')->nullable();
            $table->unsignedInteger('estimated_time')->default(60);
            $table->unsignedInteger('points')->default(1);
            $table->string('language', 12)->default('en');
            $table->string('status')->default('draft')->index();
            $table->string('visibility')->default('global')->index();
            $table->unsignedInteger('usage_count')->default(0)->index();
            $table->decimal('accuracy_rate', 5, 2)->nullable()->index();
            $table->unsignedInteger('report_count')->default(0);
            $table->decimal('quality_score', 6, 2)->default(50);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'class_id', 'subject_id'], 'quiz_questions_tenant_class_subject_idx');
            $table->index(['class_id', 'subject_id', 'difficulty_score'], 'quiz_questions_pool_idx');
            $table->index(['class_id', 'subject_id', 'chapter_id', 'topic_id'], 'quiz_questions_topic_balance_idx');
            $table->index(['status', 'visibility', 'difficulty_score'], 'quiz_questions_visibility_idx');
        });

        Schema::create('quiz_question_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->string('tag')->index();
            $table->timestamps();

            $table->unique(['question_id', 'tag']);
        });

        Schema::create('quiz_templates', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->string('name');
            $table->string('mode')->index();
            $table->unsignedInteger('question_count');
            $table->json('difficulty_rules_json');
            $table->unsignedInteger('time_limit_seconds')->nullable();
            $table->unsignedInteger('time_per_question')->nullable();
            $table->unsignedInteger('attempt_limit')->default(1);
            $table->string('attempt_window')->default('event');
            $table->string('leaderboard_scope')->nullable();
            $table->boolean('leaderboard_enabled')->default(false);
            $table->boolean('anti_cheat_enabled')->default(false);
            $table->json('rules_json')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['tenant_id', 'mode', 'is_active']);
        });

        Schema::create('quiz_master_sets', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->foreignId('template_id')->constrained('quiz_templates');
            $table->string('mode')->index();
            $table->string('title');
            $table->unsignedBigInteger('class_id')->nullable()->index();
            $table->unsignedBigInteger('subject_id')->nullable()->index();
            $table->string('scope')->default('school')->index();
            $table->string('scope_id')->nullable()->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status')->default('draft')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['mode', 'class_id', 'subject_id', 'status'], 'quiz_master_sets_lookup_idx');
        });

        Schema::create('quiz_master_set_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('master_set_id')->constrained('quiz_master_sets')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_questions');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['master_set_id', 'question_id']);
        });

        Schema::create('student_quiz_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->unsignedBigInteger('subject_id')->nullable()->index();
            $table->unsignedInteger('skill_rating')->default(1200);
            $table->unsignedInteger('practice_streak')->default(0);
            $table->timestamp('last_practice_at')->nullable();
            $table->json('weak_topics_json')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'student_id', 'subject_id'], 'student_quiz_profile_unique');
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->unsignedBigInteger('school_id')->nullable()->index();
            $table->string('quiz_mode')->index();
            $table->foreignId('template_id')->nullable()->constrained('quiz_templates');
            $table->foreignId('master_set_id')->nullable()->constrained('quiz_master_sets');
            $table->unsignedBigInteger('class_id')->nullable()->index();
            $table->unsignedBigInteger('subject_id')->nullable()->index();
            $table->unsignedInteger('question_count')->default(0);
            $table->decimal('score', 10, 2)->default(0);
            $table->decimal('max_score', 10, 2)->default(0);
            $table->decimal('accuracy', 5, 2)->default(0);
            $table->unsignedInteger('time_taken')->default(0);
            $table->unsignedInteger('xp_earned')->default(0);
            $table->unsignedInteger('rank')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_completed')->default(false)->index();
            $table->boolean('is_flagged')->default(false)->index();
            $table->json('flags_json')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'quiz_mode', 'created_at'], 'quiz_attempts_limit_idx');
            $table->index(['quiz_mode', 'class_id', 'subject_id', 'is_completed'], 'quiz_attempts_leaderboard_idx');
        });

        Schema::create('quiz_attempt_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_questions');
            $table->unsignedInteger('position')->default(0);
            $table->json('options_json');
            $table->json('option_order_json')->nullable();
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
        });

        Schema::create('quiz_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_questions');
            $table->json('selected_answer_json')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->decimal('points_awarded', 8, 2)->default(0);
            $table->unsignedInteger('time_taken')->default(0);
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
        });

        Schema::create('student_question_histories', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->foreignId('question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->foreignId('attempt_id')->nullable()->constrained('quiz_attempts')->nullOnDelete();
            $table->boolean('is_correct')->default(false);
            $table->timestamp('attempted_at')->index();
            $table->timestamps();

            $table->index(['student_id', 'question_id', 'attempted_at'], 'student_question_history_recent_idx');
        });

        Schema::create('quiz_leaderboards', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->string('scope')->index();
            $table->string('scope_id')->nullable()->index();
            $table->string('period_key')->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->foreignId('attempt_id')->nullable()->constrained('quiz_attempts')->nullOnDelete();
            $table->decimal('score', 10, 2)->default(0);
            $table->decimal('accuracy', 5, 2)->default(0);
            $table->unsignedInteger('time_taken')->default(0);
            $table->unsignedInteger('rank')->nullable();
            $table->json('public_snapshot_json')->nullable();
            $table->timestamps();

            $table->unique(['scope', 'scope_id', 'period_key', 'student_id'], 'quiz_leaderboards_unique');
            $table->index(['scope', 'scope_id', 'period_key', 'score'], 'quiz_leaderboards_rank_idx');
        });

        Schema::create('quiz_events', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->foreignId('attempt_id')->nullable()->constrained('quiz_attempts')->cascadeOnDelete();
            $table->unsignedBigInteger('student_id')->nullable()->index();
            $table->string('event_type')->index();
            $table->json('payload_json')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_events');
        Schema::dropIfExists('quiz_leaderboards');
        Schema::dropIfExists('student_question_histories');
        Schema::dropIfExists('quiz_attempt_answers');
        Schema::dropIfExists('quiz_attempt_questions');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('student_quiz_profiles');
        Schema::dropIfExists('quiz_master_set_questions');
        Schema::dropIfExists('quiz_master_sets');
        Schema::dropIfExists('quiz_templates');
        Schema::dropIfExists('quiz_question_tags');
        Schema::dropIfExists('quiz_questions');
    }
};
