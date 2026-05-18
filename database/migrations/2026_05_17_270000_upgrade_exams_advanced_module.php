<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Extend exams table ────────────────────────────────────────────
        Schema::table('exams', function (Blueprint $table) {
            // exam_category & grading_system already added by earlier migration
            // Only add the truly new columns
            $table->string('scope_type', 20)->nullable()->default('k12')->after('grading_system')
                ->comment('k12|higher_ed|both');

            $table->date('start_date')->nullable()->after('scope_type');
            $table->date('end_date')->nullable()->after('start_date');
            $table->date('result_date')->nullable()->after('end_date');
            $table->text('description')->nullable()->after('result_date');
        });

        // ── 2. Create exam_weightages (for combined exams) ───────────────────
        Schema::create('exam_weightages', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();

            // The "parent" combined exam
            $table->unsignedBigInteger('exam_id');
            // The component exam that contributes to the combined result
            $table->unsignedBigInteger('component_exam_id');

            // Percentage weight (must total 100 across components for an exam)
            $table->decimal('weightage', 5, 2)->default(0);

            $table->timestamps();

            $table->foreign('exam_id')->references('id')->on('exams')->onDelete('cascade');
            $table->foreign('component_exam_id')->references('id')->on('exams')->onDelete('cascade');

            $table->unique(['tenant_id', 'exam_id', 'component_exam_id'], 'ew_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_weightages');

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['scope_type', 'start_date', 'end_date', 'result_date', 'description']);
        });
    }
};
