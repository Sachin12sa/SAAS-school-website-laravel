<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Department-shared course-plan templates. A plan flagged is_template appears in
 * a shared library; new plans can seed their units from it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('course_plans') && ! Schema::hasColumn('course_plans', 'is_template')) {
            Schema::table('course_plans', function (Blueprint $table) {
                $table->boolean('is_template')->default(false)->index()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('course_plans') && Schema::hasColumn('course_plans', 'is_template')) {
            Schema::table('course_plans', fn (Blueprint $t) => $t->dropColumn('is_template'));
        }
    }
};
