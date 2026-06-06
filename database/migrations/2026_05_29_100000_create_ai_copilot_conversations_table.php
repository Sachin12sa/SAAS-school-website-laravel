<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_copilot_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('user_id');
            $table->string('title', 120)->default('New Conversation');
            $table->longText('messages')->nullable();         // JSON: [{role, content, ts}]
            $table->unsignedSmallInteger('message_count')->default(0);
            $table->string('model_preference', 20)->default('quick'); // quick|smart
            $table->dateTime('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_copilot_conversations');
    }
};
