<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('weeks')) {
            Schema::create('weeks', function (Blueprint $table) {
                $table->id();
                $table->string('name', 20)->unique();
                $table->string('fullcalender_day', 20)->nullable();
                $table->unsignedTinyInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $weeks = [
            ['name' => 'Sunday', 'fullcalender_day' => 'sunday', 'sort_order' => 1],
            ['name' => 'Monday', 'fullcalender_day' => 'monday', 'sort_order' => 2],
            ['name' => 'Tuesday', 'fullcalender_day' => 'tuesday', 'sort_order' => 3],
            ['name' => 'Wednesday', 'fullcalender_day' => 'wednesday', 'sort_order' => 4],
            ['name' => 'Thursday', 'fullcalender_day' => 'thursday', 'sort_order' => 5],
            ['name' => 'Friday', 'fullcalender_day' => 'friday', 'sort_order' => 6],
            ['name' => 'Saturday', 'fullcalender_day' => 'saturday', 'sort_order' => 7],
        ];

        foreach ($weeks as $week) {
            DB::table('weeks')->updateOrInsert(['name' => $week['name']], $week);
        }

        if (! Schema::hasTable('class_subjects')) {
            Schema::create('class_subjects', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained('class_sections')->nullOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->tinyInteger('status')->default(0);
                $table->tinyInteger('is_delete')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'class_id', 'section_id', 'is_delete'], 'cs_tenant_class_section_delete_idx');
            });
        } else {
            Schema::table('class_subjects', function (Blueprint $table) {
                if (! Schema::hasColumn('class_subjects', 'tenant_id')) {
                    $table->string('tenant_id')->nullable()->index()->after('id');
                }
                if (! Schema::hasColumn('class_subjects', 'section_id')) {
                    $table->foreignId('section_id')->nullable()->after('class_id');
                }
                if (! Schema::hasColumn('class_subjects', 'is_delete')) {
                    $table->tinyInteger('is_delete')->default(0)->after('status');
                }
            });
        }

        if (! Schema::hasTable('class_subject_timetables')) {
            Schema::create('class_subject_timetables', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained('class_sections')->nullOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('week_id')->constrained('weeks')->cascadeOnDelete();
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->string('room_number', 80)->nullable();
                $table->boolean('is_break')->default(false);
                $table->string('title', 80)->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'class_id', 'section_id', 'week_id'], 'cst_tenant_class_section_week_idx');
                $table->index(['tenant_id', 'teacher_id', 'week_id'], 'cst_tenant_teacher_week_idx');
            });
        } else {
            Schema::table('class_subject_timetables', function (Blueprint $table) {
                if (! Schema::hasColumn('class_subject_timetables', 'tenant_id')) {
                    $table->string('tenant_id')->nullable()->index()->after('id');
                }
                if (! Schema::hasColumn('class_subject_timetables', 'teacher_id')) {
                    $table->foreignId('teacher_id')->nullable()->after('section_id');
                }
                if (! Schema::hasColumn('class_subject_timetables', 'is_break')) {
                    $table->boolean('is_break')->default(false)->after('room_number');
                }
                if (! Schema::hasColumn('class_subject_timetables', 'title')) {
                    $table->string('title', 80)->nullable()->after('is_break');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('class_subject_timetables');
        Schema::dropIfExists('class_subjects');
        Schema::dropIfExists('weeks');
    }
};
