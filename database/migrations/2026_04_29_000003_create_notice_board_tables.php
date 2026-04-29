<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notice_boards')) {
            Schema::create('notice_boards', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->date('notice_date')->nullable();
                $table->date('publish_date')->nullable();
                $table->longText('message')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_delete')->default(false)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('notice_board_messages')) {
            Schema::create('notice_board_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('notice_board_id')->constrained('notice_boards')->cascadeOnDelete();
                $table->unsignedTinyInteger('message_to')->index();
                $table->timestamps();

                $table->unique(['notice_board_id', 'message_to']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_board_messages');
        Schema::dropIfExists('notice_boards');
    }
};
