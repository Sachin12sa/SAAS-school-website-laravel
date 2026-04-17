<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->decimal('discount', 8, 2)->default(0)->after('price');
            $table->integer('student_limit')->default(0)->after('discount'); // 0 = unlimited
            $table->integer('parents_limit')->default(0)->after('student_limit');
            $table->integer('staff_limit')->default(0)->after('parents_limit');
            $table->integer('teacher_limit')->default(0)->after('staff_limit');
            $table->enum('period_type', ['days', 'months', 'years', 'lifetime'])->default('months')->after('interval');
            $table->integer('period_value')->default(1)->after('period_type');
            $table->boolean('is_recommended')->default(false)->after('is_active');
            $table->boolean('is_free_trial')->default(false)->after('is_recommended');
            $table->boolean('show_website')->default(true)->after('is_free_trial');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn([
                'discount', 'student_limit', 'parents_limit', 'staff_limit',
                'teacher_limit', 'period_type', 'period_value',
                'is_recommended', 'is_free_trial', 'show_website',
            ]);
        });
    }
};