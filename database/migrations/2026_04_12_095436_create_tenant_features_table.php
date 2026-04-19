<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::create('tenant_features', function (Blueprint $table) {
        $table->id();
        $table->string('tenant_id'); // string — stancl uses string IDs (not integer)
        $table->string('feature');   // 'library', 'fees', 'sms', 'sms_alerts'
        $table->timestamp('granted_at')->useCurrent();
        $table->dateTime('expires_at')->nullable(); // NULL = never expires — dateTime avoids MySQL 5.7 strict mode issue
        $table->unsignedBigInteger('granted_by')->nullable();
        $table->string('note')->nullable();
        $table->timestamps();
        $table->unique(['tenant_id', 'feature']);
        $table->foreign('tenant_id')
              ->references('id')->on('tenants')
              ->onDelete('cascade');
    });
}

public function down(): void
{
    Schema::dropIfExists('tenant_features');
}
};
