<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_send_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36)->index();
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->text('message');
            $table->string('target_type', 30);        // all, user_type, class, selected
            $table->string('target_label', 120)->nullable(); // "Class 5A", "Teachers", etc.
            $table->unsignedInteger('recipient_count')->default(0);
            $table->string('driver', 20)->default('log');
            $table->string('status', 20)->default('queued'); // queued, completed, failed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_send_logs');
    }
};
