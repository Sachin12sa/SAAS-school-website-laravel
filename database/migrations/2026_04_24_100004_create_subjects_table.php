<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subjects')) {
            return;
        }

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('name', 100);
            $table->string('code', 50)->nullable();
            $table->string('author', 120)->nullable();
            $table->tinyInteger('type')->default(0);   // 0=Theory, 1=Practical
            $table->decimal('theory_credit_hour', 5, 2)->default(0);
            $table->decimal('practical_credit_hour', 5, 2)->default(0);
            $table->boolean('calculate_marks')->default(true);
            $table->tinyInteger('status')->default(0); // 0=Active, 1=Inactive
            $table->tinyInteger('is_delete')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'status', 'is_delete']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
