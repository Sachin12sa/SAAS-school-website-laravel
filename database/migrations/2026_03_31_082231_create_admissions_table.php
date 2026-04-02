<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('student_name');
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->string('applying_for_class');      // "Grade 5", "Nursery"
            $table->string('parent_name');
            $table->string('parent_email');
            $table->string('parent_phone');
            $table->text('address')->nullable();
            $table->text('message')->nullable();
            $table->enum('status', [
                'pending', 'reviewing', 'accepted', 'rejected'
            ])->default('pending');
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void { Schema::dropIfExists('admissions'); }
};