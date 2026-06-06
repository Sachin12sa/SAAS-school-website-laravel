<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * student_previous_schools — stores a student's academic history.
 *
 * Audit S11 Fix: the admission form collected prev_school_name[], level[], board[] etc.
 * but the controller had a TODO and never saved it. This table now persists that data.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_previous_schools')) {
            Schema::create('student_previous_schools', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->unsignedBigInteger('student_id');
                $table->string('school_name',  200);
                $table->string('level',        100)->nullable()->comment('e.g. Primary, Secondary, +2');
                $table->string('board',        150)->nullable()->comment('e.g. CBSE, NEB, Cambridge');
                $table->string('school_type',   50)->nullable()->comment('government|private|semi_private');
                $table->string('symbol_number', 80)->nullable();
                $table->year('pass_year')->nullable();
                $table->decimal('percentage',   5, 2)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['tenant_id', 'student_id'], 'sps_tenant_student_idx');

                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
                $table->foreign('student_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_previous_schools');
    }
};
