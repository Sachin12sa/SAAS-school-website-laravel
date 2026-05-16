<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buses', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('bus_number');           // vehicle registration number
            $table->string('model')->nullable();
            $table->unsignedInteger('capacity')->default(0);
            $table->string('driver_name')->nullable();
            $table->string('driver_phone')->nullable();
            $table->string('conductor_name')->nullable();
            $table->string('conductor_phone')->nullable();
            $table->date('insurance_expiry')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('bus_routes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('route_name');
            $table->string('start_point')->nullable();
            $table->string('end_point')->nullable();
            $table->decimal('monthly_fee', 8, 2)->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('bus_stops', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->cascadeOnDelete();
            $table->string('stop_name');
            $table->unsignedInteger('stop_order')->default(0);
            $table->time('pickup_time')->nullable();
            $table->time('drop_time')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'bus_route_id']);
        });

        Schema::create('bus_allotments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('bus_id')->constrained('buses')->cascadeOnDelete();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->cascadeOnDelete();
            $table->foreignId('bus_stop_id')->nullable()->constrained('bus_stops')->nullOnDelete();
            $table->enum('allotment_type', ['pickup', 'drop', 'both'])->default('both');
            $table->unsignedInteger('academic_session_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'bus_id', 'status']);
            $table->index(['tenant_id', 'bus_route_id', 'status']);
            $table->index(['tenant_id', 'student_id', 'status']);
        });

        Schema::create('bus_attendances', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('bus_id')->constrained('buses')->cascadeOnDelete();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->enum('status', ['present', 'absent'])->default('present');
            $table->enum('attendance_type', ['pickup', 'drop']);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['tenant_id', 'student_id', 'attendance_date', 'attendance_type'], 'bus_att_student_date_type_uniq');
            $table->index(['tenant_id', 'bus_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_attendances');
        Schema::dropIfExists('bus_allotments');
        Schema::dropIfExists('bus_stops');
        Schema::dropIfExists('bus_routes');
        Schema::dropIfExists('buses');
    }
};
