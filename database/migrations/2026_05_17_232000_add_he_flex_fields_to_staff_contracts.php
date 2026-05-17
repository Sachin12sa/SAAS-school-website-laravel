<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_contracts', function (Blueprint $table) {
            // How teacher is paid — extends existing payroll_mode
            $table->enum('payment_basis', ['fixed', 'hourly', 'per_lecture', 'credit_hour'])
                  ->default('fixed')
                  ->after('payroll_mode');

            // Per-lecture and credit-hour rates for visiting/part-time HE faculty
            $table->decimal('per_lecture_rate', 10, 2)->default(0)->after('payment_basis');
            $table->decimal('credit_hour_rate', 10, 2)->default(0)->after('per_lecture_rate');

            // Flexible range (stored as minutes, consistent with target_minutes_per_week)
            $table->unsignedInteger('min_minutes_per_week')->nullable()->after('target_minutes_per_week');
            $table->unsignedInteger('max_minutes_per_week')->nullable()->after('min_minutes_per_week');

            // Is this contract for HE visiting faculty? Drives payroll calculation
            $table->boolean('is_he_faculty')->default(false)->after('employment_type');

            // Program scope — a visiting lecturer may only be contracted per program
            $table->unsignedBigInteger('program_id')->nullable()->after('is_he_faculty');
        });
    }

    public function down(): void
    {
        Schema::table('staff_contracts', function (Blueprint $table) {
            $table->dropColumn([
                'payment_basis', 'per_lecture_rate', 'credit_hour_rate',
                'min_minutes_per_week', 'max_minutes_per_week',
                'is_he_faculty', 'program_id',
            ]);
        });
    }
};
