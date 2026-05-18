<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('timetable_patterns', function(Blueprint $table){$table->id();$table->string('tenant_id')->index();$table->string('name');$table->string('day_type',40)->default('normal');$table->text('description')->nullable();$table->json('slots');$table->boolean('is_active')->default(true);$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();$table->timestamps();$table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();});
  Schema::create('approval_workflows', function(Blueprint $table){$table->id();$table->string('tenant_id')->index();$table->string('name');$table->string('workflow_key',80);$table->text('description')->nullable();$table->json('steps');$table->boolean('is_active')->default(true);$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();$table->timestamps();$table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();$table->unique(['tenant_id','workflow_key']);});
 }
 public function down(): void { Schema::dropIfExists('approval_workflows'); Schema::dropIfExists('timetable_patterns'); }
};
