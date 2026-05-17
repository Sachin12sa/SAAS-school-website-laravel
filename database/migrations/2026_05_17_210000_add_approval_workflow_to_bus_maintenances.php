<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bus_maintenances', function (Blueprint $table) {
            // Approval workflow
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])
                  ->default('pending')
                  ->after('status');

            $table->unsignedBigInteger('requested_by')->nullable()->after('approval_status');
            $table->unsignedBigInteger('approved_by')->nullable()->after('requested_by');
            $table->dateTime('approved_at')->nullable()->after('approved_by');
            $table->string('rejection_reason')->nullable()->after('approved_at');

            // Finance details filled at approval time
            $table->string('invoice_number')->nullable()->after('rejection_reason');
            $table->enum('payment_method', ['cash', 'bank_transfer', 'cheque', 'online'])
                  ->nullable()
                  ->after('invoice_number');
        });
    }

    public function down(): void
    {
        Schema::table('bus_maintenances', function (Blueprint $table) {
            $table->dropColumn([
                'approval_status', 'requested_by', 'approved_by',
                'approved_at', 'rejection_reason', 'invoice_number', 'payment_method',
            ]);
        });
    }
};
