<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('chat')) {
            Schema::create('chat', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->unsignedBigInteger('sender_id')->index();
                $table->unsignedBigInteger('receiver_id')->index();
                $table->text('message')->nullable();
                $table->string('file')->nullable();
                $table->string('file_type')->nullable(); // image/doc/pdf/other
                $table->string('file_original_name')->nullable();
                $table->tinyInteger('status')->default(0); // 0=unread, 1=read, 2=deleted
                $table->timestamps();
            });
        } else {
            Schema::table('chat', function (Blueprint $table) {
                if (!Schema::hasColumn('chat', 'tenant_id')) {
                    $table->string('tenant_id')->index()->after('id');
                }
                if (!Schema::hasColumn('chat', 'file_type')) {
                    $table->string('file_type')->nullable()->after('file');
                }
                if (!Schema::hasColumn('chat', 'file_original_name')) {
                    $table->string('file_original_name')->nullable()->after('file_type');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat');
    }
};
