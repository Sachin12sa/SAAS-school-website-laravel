<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_subject_timetables', function (Blueprint $table) {
            $table->boolean('is_combined')->default(false)->after('lecture_type');
            $table->string('combine_label', 120)->nullable()->after('is_combined');
            $table->unsignedTinyInteger('combined_sections_count')->default(1)->after('combine_label');
        });

        Schema::create('timetable_combined_sections', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('timetable_id');
            $table->unsignedBigInteger('he_section_id');
            $table->timestamps();

            $table->unique(['timetable_id', 'he_section_id']);
            $table->foreign('timetable_id')->references('id')->on('class_subject_timetables')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_combined_sections');
        Schema::table('class_subject_timetables', function (Blueprint $table) {
            $table->dropColumn(['is_combined', 'combine_label', 'combined_sections_count']);
        });
    }
};
