<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_types', function (Blueprint $table) {
            $table->boolean('is_recurring')->default(false)->after('frequency');
            $table->boolean('is_discountable')->default(true)->after('is_recurring');
            $table->boolean('is_advanceable')->default(false)->after('is_discountable');
            $table->unsignedBigInteger('chart_account_id')->nullable()->after('is_advanceable');

            $table->foreign('chart_account_id')
                ->references('id')->on('chart_of_accounts')
                ->nullOnDelete();
        });

        // Backfill is_recurring from existing frequency column
        DB::table('fee_types')
            ->where('frequency', '!=', 'one_time')
            ->update(['is_recurring' => true]);
    }

    public function down(): void
    {
        Schema::table('fee_types', function (Blueprint $table) {
            $table->dropForeign(['chart_account_id']);
            $table->dropColumn(['is_recurring', 'is_discountable', 'is_advanceable', 'chart_account_id']);
        });
    }
};
