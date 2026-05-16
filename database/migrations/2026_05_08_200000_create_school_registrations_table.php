<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_registrations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('school_name', 150);
            $table->string('subdomain', 63);
            $table->string('admin_name', 150);
            $table->string('admin_email', 150);
            $table->string('admin_phone', 20);
            $table->string('address', 255)->nullable();
            $table->enum('school_type', ['primary', 'secondary', 'higher_secondary', 'university', 'other'])->default('primary');
            $table->string('student_count_range', 50)->nullable();
            $table->string('plan_slug', 50)->nullable();
            $table->string('admin_password');
            $table->enum('request_type', ['registration', 'demo'])->default('registration');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->string('tenant_id')->nullable();
            $table->timestamps();

            $table->foreign('approved_by')->references('id')->on('admins')->nullOnDelete();
            $table->index('status');
            $table->index('request_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_registrations');
    }
};
