<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('branch_name')->nullable()->after('name');
            $table->string('mobile_no')->nullable()->after('email');
            $table->string('currency')->nullable()->default('USD')->after('mobile_no');
            $table->string('currency_symbol')->nullable()->default('$')->after('currency');
            $table->string('city')->nullable()->after('currency_symbol');
            $table->string('state')->nullable()->after('city');
            $table->text('address')->nullable()->after('state');
            $table->string('system_logo')->nullable()->after('address');
            $table->string('text_logo')->nullable()->after('system_logo');
            $table->string('printing_logo')->nullable()->after('text_logo');
            $table->string('report_card_logo')->nullable()->after('printing_logo');
            $table->date('subscription_start')->nullable()->after('report_card_logo');
            $table->date('subscription_expiry')->nullable()->after('subscription_start');
            $table->enum('payment_status', ['paid', 'unpaid', 'offline'])->default('unpaid')->after('subscription_expiry');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'branch_name', 'mobile_no', 'currency', 'currency_symbol',
                'city', 'state', 'address', 'system_logo', 'text_logo',
                'printing_logo', 'report_card_logo', 'subscription_start',
                'subscription_expiry', 'payment_status',
            ]);
        });
    }
};