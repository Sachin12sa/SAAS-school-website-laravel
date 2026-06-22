<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Allow Higher-Ed lesson plans, which have no K-12 class — they belong to a
 * Program → Semester → Course. lesson_plans.class_id becomes nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lesson_plans') && Schema::hasColumn('lesson_plans', 'class_id')) {
            Schema::table('lesson_plans', function (Blueprint $table) {
                $table->unsignedBigInteger('class_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Left nullable — reverting could fail if HE lesson plans (null class_id) exist.
    }
};
