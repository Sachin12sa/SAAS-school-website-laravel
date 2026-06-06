<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('fee_payments', 'receipt_no')) {
            Schema::table('fee_payments', function (Blueprint $table) {
                $table->string('receipt_no')->nullable()->index()->after('transaction_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropIndex(['receipt_no']);
            $table->dropColumn('receipt_no');
        });
    }
};
