<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_structure_matrix', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->foreignId('fee_type_id')->constrained('fee_types')->cascadeOnDelete();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('section_id')->nullable();
            $table->unsignedBigInteger('academic_session_id');
            $table->foreignId('payment_period_id')->nullable()->constrained('payment_periods')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->foreign('class_id')->references('id')->on('classes')->cascadeOnDelete();
            $table->foreign('section_id')->references('id')->on('class_sections')->nullOnDelete();

            $table->unique(
                ['tenant_id', 'fee_type_id', 'class_id', 'section_id', 'academic_session_id', 'payment_period_id'],
                'fsm_unique'
            );
            $table->index(['tenant_id', 'academic_session_id'], 'fsm_tenant_session');
            $table->index(['tenant_id', 'class_id'], 'fsm_tenant_class');
        });

        Schema::create('discount_registry', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->string('name');
            $table->string('discount_category', 30)->default('scholarship');
            $table->enum('value_type', ['flat', 'percent']);
            $table->decimal('value', 12, 2);
            $table->enum('scope', ['global', 'fee_type_specific'])->default('global');
            $table->json('applicable_fee_type_ids')->nullable();
            $table->enum('combination_rule', ['stackable', 'highest_only', 'exclusive'])->default('stackable');
            $table->unsignedSmallInteger('priority')->default(0);
            $table->decimal('max_cap_amount', 12, 2)->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
            $table->index(['tenant_id', 'discount_category']);
        });

        Schema::create('student_discounts', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->unsignedBigInteger('student_id');
            $table->foreignId('discount_registry_id')->constrained('discount_registry')->cascadeOnDelete();
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->dateTime('assigned_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->unsignedBigInteger('revoked_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['tenant_id', 'student_id']);
            $table->index(['tenant_id', 'discount_registry_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_discounts');
        Schema::dropIfExists('discount_registry');
        Schema::dropIfExists('fee_structure_matrix');
    }
};
