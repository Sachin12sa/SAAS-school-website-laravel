<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_attendances')) {
            Schema::create('student_attendances', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
                $table->date('attendance_date');
                $table->unsignedTinyInteger('attendance_type');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['tenant_id', 'student_id', 'class_id', 'attendance_date'], 'student_att_unique');
                $table->index(['tenant_id', 'class_id', 'attendance_date'], 'student_att_class_date_idx');
                $table->index(['tenant_id', 'attendance_type', 'attendance_date'], 'student_att_type_date_idx');
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('teacher_attendances')) {
            Schema::create('teacher_attendances', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->date('attendance_date');
                $table->unsignedTinyInteger('attendance_type');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['tenant_id', 'teacher_id', 'attendance_date'], 'employee_att_unique');
                $table->index(['tenant_id', 'attendance_date'], 'employee_att_date_idx');
                $table->index(['tenant_id', 'attendance_type', 'attendance_date'], 'employee_att_type_date_idx');
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_attendances');
        Schema::dropIfExists('student_attendances');
    }
};
