<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opening_balances', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36);
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('academic_session_id');
            $table->decimal('opening_debit', 12, 2)->default(0);   // Arrears owed
            $table->decimal('opening_credit', 12, 2)->default(0);  // Advance paid
            $table->string('source_description')->nullable();
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->boolean('verified')->default(false);
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->nullOnDelete();

            $table->unique(['tenant_id', 'student_id', 'academic_session_id'], 'ob_unique_student_session');
            $table->index(['tenant_id', 'academic_session_id'], 'ob_tenant_session');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opening_balances');
    }
};
