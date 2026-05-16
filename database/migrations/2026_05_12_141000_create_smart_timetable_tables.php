<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->string('code', 40)->nullable();
            $table->enum('type', ['regular', 'lab', 'library', 'av_room', 'sports', 'other'])->default('regular');
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('is_shared')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['tenant_id', 'name']);
            $table->index(['tenant_id', 'type', 'is_active']);
        });

        Schema::create('school_operating_days', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('week_id')->constrained('weeks')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('label', 80)->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['tenant_id', 'week_id']);
        });

        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name', 80);
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_break')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'is_active', 'sort_order']);
        });

        Schema::table('classes', function (Blueprint $table) {
            if (! Schema::hasColumn('classes', 'home_classroom_id')) {
                $table->unsignedBigInteger('home_classroom_id')->nullable()->after('tenant_id');
                $table->foreign('home_classroom_id')->references('id')->on('classrooms')->nullOnDelete();
            }
        });

        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'preferred_classroom_id')) {
                $table->unsignedBigInteger('preferred_classroom_id')->nullable()->after('type');
                $table->unsignedSmallInteger('weekly_periods')->nullable()->after('preferred_classroom_id');
                $table->foreign('preferred_classroom_id')->references('id')->on('classrooms')->nullOnDelete();
            }
        });

        Schema::table('class_subject_timetables', function (Blueprint $table) {
            $table->unsignedBigInteger('time_slot_id')->nullable()->after('week_id');
            $table->unsignedBigInteger('classroom_id')->nullable()->after('time_slot_id');
            $table->enum('schedule_type', ['regular', 'temporary', 'substitute', 'exchange'])->default('regular')->after('title');
            $table->date('effective_date')->nullable()->after('schedule_type');
            $table->date('ends_at')->nullable()->after('effective_date');

            $table->foreign('time_slot_id')->references('id')->on('time_slots')->nullOnDelete();
            $table->foreign('classroom_id')->references('id')->on('classrooms')->nullOnDelete();
            $table->index(['tenant_id', 'classroom_id', 'week_id'], 'cst_room_week_idx');
            $table->index(['tenant_id', 'time_slot_id'], 'cst_time_slot_idx');
        });

        Schema::create('substitute_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('class_subject_timetable_id')->constrained('class_subject_timetables')->cascadeOnDelete();
            $table->unsignedBigInteger('absent_teacher_id')->nullable();
            $table->unsignedBigInteger('substitute_teacher_id');
            $table->date('assignment_date');
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->decimal('pay_amount', 10, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('absent_teacher_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('substitute_teacher_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['tenant_id', 'assignment_date', 'status']);
            $table->index(['tenant_id', 'substitute_teacher_id']);
        });

        Schema::create('timetable_changes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('class_subject_timetable_id')->nullable()->constrained('class_subject_timetables')->nullOnDelete();
            $table->enum('change_type', ['temporary', 'exchange', 'permanent', 'substitute']);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'applied', 'cancelled'])->default('applied');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('requested_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['tenant_id', 'change_type', 'status']);
        });

        Schema::create('teacher_workload_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('teacher_id');
            $table->enum('type', ['regular', 'substitute_extra', 'leave_deduction', 'manual_adjustment']);
            $table->date('work_date');
            $table->decimal('periods', 8, 2)->default(0);
            $table->decimal('amount', 10, 2)->default(0);
            $table->nullableMorphs('source');
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('teacher_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['tenant_id', 'teacher_id', 'work_date'], 'teacher_workload_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_workload_adjustments');
        Schema::dropIfExists('timetable_changes');
        Schema::dropIfExists('substitute_assignments');

        Schema::table('class_subject_timetables', function (Blueprint $table) {
            $table->dropForeign(['time_slot_id']);
            $table->dropForeign(['classroom_id']);
            $table->dropIndex('cst_room_week_idx');
            $table->dropIndex('cst_time_slot_idx');
            $table->dropColumn(['time_slot_id', 'classroom_id', 'schedule_type', 'effective_date', 'ends_at']);
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropForeign(['preferred_classroom_id']);
            $table->dropColumn(['preferred_classroom_id', 'weekly_periods']);
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->dropForeign(['home_classroom_id']);
            $table->dropColumn('home_classroom_id');
        });

        Schema::dropIfExists('time_slots');
        Schema::dropIfExists('school_operating_days');
        Schema::dropIfExists('classrooms');
    }
};
