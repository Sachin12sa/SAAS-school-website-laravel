<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'credit_hour')) {
                $table->decimal('credit_hour', 5, 2)->default(4)->after('type');
            }
            if (! Schema::hasColumn('subjects', 'theory_full_marks')) {
                $table->unsignedSmallInteger('theory_full_marks')->default(75)->after('credit_hour');
            }
            if (! Schema::hasColumn('subjects', 'practical_full_marks')) {
                $table->unsignedSmallInteger('practical_full_marks')->default(25)->after('theory_full_marks');
            }
        });

        if (! Schema::hasTable('exams')) {
            Schema::create('exams', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->tinyInteger('is_delete')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('exam_schedules')) {
            Schema::create('exam_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('exam_id');
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('section_id')->nullable();
                $table->unsignedBigInteger('subject_id');
                $table->date('exam_date')->nullable();
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->string('room_number')->nullable();
                $table->unsignedSmallInteger('full_mark')->default(100);
                $table->unsignedSmallInteger('passing_mark')->default(35);
                $table->unsignedSmallInteger('theory_full_marks')->default(75);
                $table->unsignedSmallInteger('practical_full_marks')->default(25);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['exam_id', 'class_id', 'section_id', 'subject_id'], 'exam_schedule_unique');
                $table->index(['exam_id', 'class_id']);
            });
        } else {
            Schema::table('exam_schedules', function (Blueprint $table) {
                if (! Schema::hasColumn('exam_schedules', 'section_id')) {
                    $table->unsignedBigInteger('section_id')->nullable()->after('class_id');
                }
                if (! Schema::hasColumn('exam_schedules', 'theory_full_marks')) {
                    $table->unsignedSmallInteger('theory_full_marks')->default(75)->after('passing_mark');
                }
                if (! Schema::hasColumn('exam_schedules', 'practical_full_marks')) {
                    $table->unsignedSmallInteger('practical_full_marks')->default(25)->after('theory_full_marks');
                }
            });
        }

        if (! Schema::hasTable('marks_registers')) {
            Schema::create('marks_registers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('exam_schedule_id');
                $table->unsignedBigInteger('exam_id');
                $table->unsignedBigInteger('class_id');
                $table->decimal('class_work', 6, 2)->default(0);
                $table->decimal('home_work', 6, 2)->default(0);
                $table->decimal('test_work', 6, 2)->default(0);
                $table->decimal('exam', 6, 2)->default(0);
                $table->decimal('theory_obtained', 6, 2)->default(0);
                $table->decimal('practical_obtained', 6, 2)->default(0);
                $table->boolean('is_absent')->default(false);
                $table->boolean('is_locked')->default(false);
                $table->unsignedBigInteger('locked_by')->nullable();
                $table->timestamp('locked_at')->nullable();
                $table->unsignedSmallInteger('full_mark')->default(100);
                $table->unsignedSmallInteger('passing_mark')->default(35);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'exam_schedule_id']);
                $table->index(['exam_id', 'class_id']);
            });
        } else {
            Schema::table('marks_registers', function (Blueprint $table) {
                foreach ([
                    'theory_obtained' => fn () => $table->decimal('theory_obtained', 6, 2)->default(0)->after('exam'),
                    'practical_obtained' => fn () => $table->decimal('practical_obtained', 6, 2)->default(0)->after('theory_obtained'),
                    'is_absent' => fn () => $table->boolean('is_absent')->default(false)->after('practical_obtained'),
                    'is_locked' => fn () => $table->boolean('is_locked')->default(false)->after('is_absent'),
                    'locked_by' => fn () => $table->unsignedBigInteger('locked_by')->nullable()->after('is_locked'),
                    'locked_at' => fn () => $table->timestamp('locked_at')->nullable()->after('locked_by'),
                ] as $column => $definition) {
                    if (! Schema::hasColumn('marks_registers', $column)) {
                        $definition();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            foreach (['practical_full_marks', 'theory_full_marks', 'credit_hour'] as $column) {
                if (Schema::hasColumn('subjects', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
