<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_advance_salaries', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_advance_salaries', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('staff_advance_salaries', 'office_account_id')) {
                $table->foreignId('office_account_id')->nullable()->after('paid_at')->constrained('office_accounts')->nullOnDelete();
            }
        });

        Schema::table('hostel_violations', function (Blueprint $table) {
            if (! Schema::hasColumn('hostel_violations', 'fine_status')) {
                $table->enum('fine_status', ['unpaid', 'paid', 'waived'])->default('unpaid')->after('fine_amount');
            }
            if (! Schema::hasColumn('hostel_violations', 'fine_payment_method')) {
                $table->string('fine_payment_method')->nullable()->after('fine_status');
            }
            if (! Schema::hasColumn('hostel_violations', 'fine_paid_at')) {
                $table->date('fine_paid_at')->nullable()->after('fine_payment_method');
            }
            if (! Schema::hasColumn('hostel_violations', 'fine_collected_by')) {
                $table->unsignedBigInteger('fine_collected_by')->nullable()->after('fine_paid_at');
            }
            if (! Schema::hasColumn('hostel_violations', 'fine_note')) {
                $table->text('fine_note')->nullable()->after('fine_collected_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_advance_salaries', function (Blueprint $table) {
            if (Schema::hasColumn('staff_advance_salaries', 'office_account_id')) {
                $table->dropConstrainedForeignId('office_account_id');
            }
            if (Schema::hasColumn('staff_advance_salaries', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
        });

        Schema::table('hostel_violations', function (Blueprint $table) {
            foreach (['fine_status', 'fine_payment_method', 'fine_paid_at', 'fine_collected_by', 'fine_note'] as $column) {
                if (Schema::hasColumn('hostel_violations', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
