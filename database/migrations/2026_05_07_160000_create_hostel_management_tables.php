<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostels', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->enum('type', ['Boys', 'Girls', 'Staff', 'Mixed']);
            $table->string('warden_name')->nullable();
            $table->string('warden_phone')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('hostel_id')->constrained('hostels')->cascadeOnDelete();
            $table->string('room_no');
            $table->unsignedInteger('capacity');
            $table->decimal('monthly_fee', 10, 2)->default(0);
            $table->boolean('has_ac')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'hostel_id', 'room_no']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('hostel_allotments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('hostel_id')->constrained('hostels')->restrictOnDelete();
            $table->foreignId('hostel_room_id')->constrained('hostel_rooms')->restrictOnDelete();
            $table->date('allotted_at');
            $table->date('vacated_at')->nullable();
            $table->enum('status', ['Active', 'Vacated'])->default('Active');
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'hostel_id', 'status']);
            $table->index(['tenant_id', 'hostel_room_id', 'status']);
            $table->index(['tenant_id', 'student_id', 'status'], 'hostel_student_status_idx');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('hostel_attendances', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('hostel_id')->constrained('hostels')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->enum('status', ['Present', 'Absent', 'On_Leave', 'Late_Entry']);
            $table->text('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'student_id', 'attendance_date'], 'hostel_attendance_student_date_unique');
            $table->index(['tenant_id', 'hostel_id', 'attendance_date']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('hostel_rules', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('hostel_id')->nullable()->constrained('hostels')->cascadeOnDelete();
            $table->string('title');
            $table->text('rule_description');
            $table->decimal('penalty_amount', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('hostel_gate_passes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('hostel_id')->constrained('hostels')->cascadeOnDelete();
            $table->dateTime('out_at');
            $table->dateTime('expected_return_at');
            $table->dateTime('returned_at')->nullable();
            $table->string('purpose')->nullable();
            $table->enum('status', ['Outside', 'Returned', 'Overdue'])->default('Outside');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'expected_return_at']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('hostel_violations', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('hostel_id')->constrained('hostels')->cascadeOnDelete();
            $table->foreignId('hostel_rule_id')->nullable()->constrained('hostel_rules')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->date('reported_at');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'reported_at']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_violations');
        Schema::dropIfExists('hostel_gate_passes');
        Schema::dropIfExists('hostel_rules');
        Schema::dropIfExists('hostel_attendances');
        Schema::dropIfExists('hostel_allotments');
        Schema::dropIfExists('hostel_rooms');
        Schema::dropIfExists('hostels');
    }
};
