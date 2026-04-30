<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category', 40)->default('academic')->index();
            $table->string('workspace', 40)->default('sms')->index();
            $table->string('color', 20)->default('#0d9488');
            $table->string('attachment_path')->nullable();
            $table->dateTime('start_date')->index();
            $table->dateTime('end_date')->nullable()->index();
            $table->string('start_bs_date', 20)->nullable()->index();
            $table->string('end_bs_date', 20)->nullable()->index();
            $table->boolean('is_all_day')->default(false);
            $table->boolean('is_holiday')->default(false)->index();
            $table->boolean('is_recurring')->default(false);
            $table->boolean('is_system_generated')->default(false)->index();
            $table->string('recurrence_rule')->nullable();
            $table->string('audience', 40)->default('all')->index();
            $table->string('target_role', 40)->nullable()->index();
            $table->unsignedBigInteger('class_id')->nullable()->index();
            $table->unsignedBigInteger('section_id')->nullable()->index();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'workspace', 'start_date'], 'cal_events_tenant_workspace_start_idx');
            $table->index(['tenant_id', 'category', 'start_date'], 'cal_events_tenant_category_start_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
