<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Faculties (Management, Science, Humanities, Education…) ───────────
        Schema::create('faculties', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('is_delete')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'is_delete']);
        });

        // ── Programs (BBS, BBA, BSc CSIT, MBA, MEd…) ─────────────────────────
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('faculty_id')->nullable();
            $table->string('name');
            $table->string('code')->nullable();
            $table->enum('degree_level', ['bachelor', 'master', 'phd', 'diploma'])->default('bachelor');
            $table->unsignedTinyInteger('duration_years');
            // TU / PU / KU / custom — free text so any affiliation fits
            $table->string('affiliation')->default('TU');
            // semester = two periods per year, annual = one period per year
            $table->enum('academic_system', ['semester', 'annual'])->default('semester');
            $table->unsignedTinyInteger('total_levels');   // semesters OR years
            // neb = NEB grades, percentage = simple %, gpa = credit-hour GPA
            $table->enum('grading_system', ['neb', 'percentage', 'gpa'])->default('gpa');
            $table->text('description')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->tinyInteger('is_delete')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'is_delete']);
            $table->foreign('faculty_id')->references('id')->on('faculties')->nullOnDelete();
        });

        // ── Program Levels (Semester 1-8 / Year 1-3 — reusable template) ─────
        Schema::create('program_levels', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('program_id');
            $table->unsignedTinyInteger('level_number');   // 1, 2, 3…
            $table->string('label');                       // "Semester 1" / "First Year"
            $table->enum('level_type', ['semester', 'annual_year']);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            $table->foreign('program_id')->references('id')->on('programs')->onDelete('cascade');
            $table->index(['tenant_id', 'program_id']);
            $table->unique(['program_id', 'level_number']);
        });

        // ── Batches (enrollment cohort — 2081 batch of BBS) ──────────────────
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('program_id');
            $table->string('name');          // e.g. "BBS 2081"
            $table->unsignedSmallInteger('start_year');
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->enum('status', ['active', 'completed', 'upcoming'])->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('program_id')->references('id')->on('programs')->onDelete('cascade');
            $table->index(['tenant_id', 'program_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
        Schema::dropIfExists('program_levels');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('faculties');
    }
};
