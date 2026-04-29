<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('homeworks')) {
            Schema::create('homeworks', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->nullable()->index();
                $table->string('task_type', 30)->default('homework')->index();
                $table->string('title')->nullable();
                $table->foreignId('class_id')->nullable();
                $table->foreignId('section_id')->nullable();
                $table->foreignId('subject_id')->nullable();
                $table->date('homework_date')->nullable();
                $table->date('submission_date')->nullable();
                $table->unsignedInteger('max_marks')->default(0);
                $table->decimal('weightage', 5, 2)->default(0);
                $table->string('grading_mode', 30)->default('binary');
                $table->longText('description')->nullable();
                $table->string('document_file')->nullable();
                $table->foreignId('created_by')->nullable();
                $table->tinyInteger('is_delete')->default(0);
                $table->timestamps();
            });
        } else {
            Schema::table('homeworks', function (Blueprint $table) {
                if (! Schema::hasColumn('homeworks', 'tenant_id')) {
                    $table->string('tenant_id')->nullable()->index()->after('id');
                }
                if (! Schema::hasColumn('homeworks', 'task_type')) {
                    $table->string('task_type', 30)->default('homework')->index()->after('tenant_id');
                }
                if (! Schema::hasColumn('homeworks', 'title')) {
                    $table->string('title')->nullable()->after('task_type');
                }
                if (! Schema::hasColumn('homeworks', 'section_id')) {
                    $table->unsignedBigInteger('section_id')->nullable()->after('class_id');
                }
                if (! Schema::hasColumn('homeworks', 'max_marks')) {
                    $table->unsignedInteger('max_marks')->default(0)->after('submission_date');
                }
                if (! Schema::hasColumn('homeworks', 'weightage')) {
                    $table->decimal('weightage', 5, 2)->default(0)->after('max_marks');
                }
                if (! Schema::hasColumn('homeworks', 'grading_mode')) {
                    $table->string('grading_mode', 30)->default('binary')->after('weightage');
                }
            });
        }

        if (Schema::hasTable('homeworks') && Schema::hasColumn('homeworks', 'task_type')) {
            DB::table('homeworks')->whereNull('task_type')->orWhere('task_type', '')->update(['task_type' => 'homework']);
        }

        if (! Schema::hasTable('homework_submits')) {
            Schema::create('homework_submits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('homework_id')->index();
                $table->foreignId('student_id')->index();
                $table->longText('description')->nullable();
                $table->string('document_file')->nullable();
                $table->decimal('marks', 8, 2)->nullable();
                $table->longText('feedback')->nullable();
                $table->string('status', 30)->default('submitted');
                $table->foreignId('evaluated_by')->nullable();
                $table->timestamp('evaluated_at')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('homework_submits', function (Blueprint $table) {
                if (! Schema::hasColumn('homework_submits', 'marks')) {
                    $table->decimal('marks', 8, 2)->nullable()->after('document_file');
                }
                if (! Schema::hasColumn('homework_submits', 'feedback')) {
                    $table->longText('feedback')->nullable()->after('marks');
                }
                if (! Schema::hasColumn('homework_submits', 'status')) {
                    $table->string('status', 30)->default('submitted')->after('feedback');
                }
                if (! Schema::hasColumn('homework_submits', 'evaluated_by')) {
                    $table->unsignedBigInteger('evaluated_by')->nullable()->after('status');
                }
                if (! Schema::hasColumn('homework_submits', 'evaluated_at')) {
                    $table->timestamp('evaluated_at')->nullable()->after('evaluated_by');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('homework_submits')) {
            Schema::table('homework_submits', function (Blueprint $table) {
                foreach (['marks', 'feedback', 'status', 'evaluated_by', 'evaluated_at'] as $column) {
                    if (Schema::hasColumn('homework_submits', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('homeworks')) {
            Schema::table('homeworks', function (Blueprint $table) {
                foreach (['tenant_id', 'task_type', 'title', 'max_marks', 'weightage', 'grading_mode'] as $column) {
                    if (Schema::hasColumn('homeworks', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
