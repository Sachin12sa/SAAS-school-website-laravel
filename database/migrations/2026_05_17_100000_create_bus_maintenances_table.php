<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_maintenances', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('bus_id');
            $table->enum('type', ['service', 'repair', 'fuel', 'inspection', 'tyre', 'other'])->default('service');
            $table->date('date');
            $table->decimal('cost', 10, 2)->default(0);
            $table->string('description')->nullable();
            $table->date('next_due_date')->nullable();
            $table->unsignedInteger('mileage')->nullable();
            $table->string('done_by')->nullable();
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('completed');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->foreign('bus_id')->references('id')->on('buses')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_maintenances');
    }
};
