<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marks_grades')) {
            Schema::create('marks_grades', function (Blueprint $table) {
                $table->id();
                $table->string('name', 20);
                $table->decimal('grade_point', 3, 1)->default(0);
                $table->decimal('percent_from', 5, 2);
                $table->decimal('percent_to', 5, 2);
                $table->string('remarks')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('marks_grades', function (Blueprint $table) {
                if (! Schema::hasColumn('marks_grades', 'grade_point')) {
                    $table->decimal('grade_point', 3, 1)->default(0)->after('name');
                }
                if (! Schema::hasColumn('marks_grades', 'remarks')) {
                    $table->string('remarks')->nullable()->after('percent_to');
                }
            });
        }

        if (DB::table('marks_grades')->count() === 0) {
            $now = now();
            DB::table('marks_grades')->insert([
                ['name' => 'A+', 'grade_point' => 4.0, 'percent_from' => 90, 'percent_to' => 100, 'remarks' => 'Outstanding', 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'A', 'grade_point' => 3.6, 'percent_from' => 80, 'percent_to' => 89.99, 'remarks' => 'Excellent', 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'B+', 'grade_point' => 3.2, 'percent_from' => 70, 'percent_to' => 79.99, 'remarks' => 'Very Good', 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'B', 'grade_point' => 2.8, 'percent_from' => 60, 'percent_to' => 69.99, 'remarks' => 'Good', 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'C+', 'grade_point' => 2.4, 'percent_from' => 50, 'percent_to' => 59.99, 'remarks' => 'Satisfactory', 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'C', 'grade_point' => 2.0, 'percent_from' => 40, 'percent_to' => 49.99, 'remarks' => 'Acceptable', 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'D', 'grade_point' => 1.6, 'percent_from' => 35, 'percent_to' => 39.99, 'remarks' => 'Basic/Pass', 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'NG', 'grade_point' => 0.0, 'percent_from' => 0, 'percent_to' => 34.99, 'remarks' => 'Not Graded', 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (! Schema::hasTable('exam_halls')) {
            Schema::create('exam_halls', function (Blueprint $table) {
                $table->id();
                $table->string('hall_no', 50);
                $table->unsignedInteger('no_of_seats');
                $table->boolean('status')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('exam_mark_distributions')) {
            Schema::create('exam_mark_distributions', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->decimal('full_marks', 6, 2)->default(0);
                $table->decimal('pass_marks', 6, 2)->default(0);
                $table->enum('component', ['theory', 'practical'])->default('practical');
                $table->unsignedTinyInteger('sort_order')->default(0);
                $table->boolean('status')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('exam_mark_distributions') && DB::table('exam_mark_distributions')->count() === 0) {
            $now = now();
            DB::table('exam_mark_distributions')->insert([
                ['name' => 'Theory/Written', 'full_marks' => 75, 'pass_marks' => 26.25, 'component' => 'theory', 'sort_order' => 1, 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Attendance', 'full_marks' => 4, 'pass_marks' => 0, 'component' => 'practical', 'sort_order' => 2, 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Practical/Internal', 'full_marks' => 21, 'pass_marks' => 10, 'component' => 'practical', 'sort_order' => 3, 'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_mark_distributions');
        Schema::dropIfExists('exam_halls');
    }
};
