<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subjects')) {
            Schema::table('subjects', function (Blueprint $table) {
                if (! Schema::hasColumn('subjects', 'theory_pass_marks')) {
                    $table->decimal('theory_pass_marks', 6, 2)->default(26.25)->after('theory_full_marks');
                }

                if (! Schema::hasColumn('subjects', 'practical_pass_marks')) {
                    $table->decimal('practical_pass_marks', 6, 2)->default(10)->after('practical_full_marks');
                }
            });

            DB::table('subjects')->update([
                'theory_pass_marks' => DB::raw('ROUND(theory_full_marks * 0.35, 2)'),
                'practical_pass_marks' => DB::raw('ROUND(practical_full_marks * 0.40, 2)'),
                'credit_hour' => DB::raw('COALESCE(theory_credit_hour, 0) + COALESCE(practical_credit_hour, 0)'),
            ]);
        }

        if (Schema::hasTable('exam_schedules')) {
            Schema::table('exam_schedules', function (Blueprint $table) {
                if (! Schema::hasColumn('exam_schedules', 'theory_pass_marks')) {
                    $table->decimal('theory_pass_marks', 6, 2)->default(26.25)->after('theory_full_marks');
                }

                if (! Schema::hasColumn('exam_schedules', 'practical_pass_marks')) {
                    $table->decimal('practical_pass_marks', 6, 2)->default(10)->after('practical_full_marks');
                }
            });

            DB::table('exam_schedules')->update([
                'theory_pass_marks' => DB::raw('ROUND(theory_full_marks * 0.35, 2)'),
                'practical_pass_marks' => DB::raw('ROUND(practical_full_marks * 0.40, 2)'),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('exam_schedules')) {
            Schema::table('exam_schedules', function (Blueprint $table) {
                foreach (['practical_pass_marks', 'theory_pass_marks'] as $column) {
                    if (Schema::hasColumn('exam_schedules', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('subjects')) {
            Schema::table('subjects', function (Blueprint $table) {
                foreach (['practical_pass_marks', 'theory_pass_marks'] as $column) {
                    if (Schema::hasColumn('subjects', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
