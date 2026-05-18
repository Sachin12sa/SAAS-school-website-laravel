<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('saved_report_views', function(Blueprint $table){$table->id();$table->uuid('tenant_id')->index();$table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();$table->string('report_key');$table->string('name');$table->json('filters')->nullable();$table->json('visible_columns')->nullable();$table->string('chart_type')->nullable();$table->timestamps();}); }
 public function down(): void { Schema::dropIfExists('saved_report_views'); }
};
