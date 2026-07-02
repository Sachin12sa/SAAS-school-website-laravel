<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Preferred billing cycle picked on the landing pricing switcher
     * (monthly / quarterly / yearly) — carried on the registration so the
     * team knows the school's intent before the first payment.
     */
    public function up(): void
    {
        Schema::table('school_registrations', function (Blueprint $table) {
            $table->string('billing_cycle', 20)->nullable()->after('plan_slug');
        });
    }

    public function down(): void
    {
        Schema::table('school_registrations', function (Blueprint $table) {
            $table->dropColumn('billing_cycle');
        });
    }
};
