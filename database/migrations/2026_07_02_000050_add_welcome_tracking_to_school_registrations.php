<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Track the welcome notifications sent when a school registration is
 * approved — email now, SMS later (the columns are ready for the SMS API).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_registrations', function (Blueprint $table) {
            // Email: null = not sent, 'sent' = delivered to mailer, 'failed' = threw
            $table->string('welcome_email_status', 20)->nullable()->after('tenant_id');
            $table->dateTime('welcome_email_sent_at')->nullable()->after('welcome_email_status');
            $table->string('welcome_email_error', 500)->nullable()->after('welcome_email_sent_at');
            // SMS: scaffolded for when the SMS API is wired up
            $table->string('welcome_sms_status', 20)->nullable()->after('welcome_email_error');
            $table->dateTime('welcome_sms_sent_at')->nullable()->after('welcome_sms_status');
        });
    }

    public function down(): void
    {
        Schema::table('school_registrations', function (Blueprint $table) {
            $table->dropColumn([
                'welcome_email_status', 'welcome_email_sent_at', 'welcome_email_error',
                'welcome_sms_status', 'welcome_sms_sent_at',
            ]);
        });
    }
};
