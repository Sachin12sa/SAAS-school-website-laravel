<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_class_provider_settings', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('provider', 30);
            $table->boolean('is_enabled')->default(false);
            $table->json('credentials')->nullable();
            $table->json('options')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'provider']);
        });

        Schema::create('live_classes', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('provider', 30)->index();
            $table->string('title');
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('class_sections')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(40);
            $table->string('timezone', 80)->default('Asia/Kathmandu');
            $table->string('meeting_id')->nullable()->index();
            $table->string('meeting_password')->nullable();
            $table->text('join_url')->nullable();
            $table->text('start_url')->nullable();
            $table->string('calendar_event_id')->nullable()->index();
            $table->json('provider_payload')->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 30)->default('scheduled')->index();
            $table->boolean('send_notification_sms')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'class_id', 'section_id']);
        });

        Schema::create('live_class_attendances', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('live_class_id')->constrained('live_classes')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('participant_name')->nullable();
            $table->string('participant_email')->nullable()->index();
            $table->string('participant_user_id')->nullable();
            $table->dateTime('joined_at')->nullable();
            $table->dateTime('left_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->json('provider_payload')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'live_class_id', 'participant_email'], 'live_attendance_email_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_class_attendances');
        Schema::dropIfExists('live_classes');
        Schema::dropIfExists('live_class_provider_settings');
    }
};
