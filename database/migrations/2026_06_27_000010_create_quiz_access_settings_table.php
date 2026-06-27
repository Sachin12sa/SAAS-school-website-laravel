<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('quiz_access_settings')) {
            return;
        }

        Schema::create('quiz_access_settings', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            // 'grade' => scope_id is the grade number (1-10); 'class' => scope_id is class_id.
            $table->string('scope', 10);
            $table->unsignedInteger('scope_id');
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'scope', 'scope_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_access_settings');
    }
};
