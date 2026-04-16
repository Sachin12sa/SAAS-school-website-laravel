<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::table('plans', function (Blueprint $table) {
        $table->json('features')->nullable()->after('price');
        // Will store: {"sms":true,"attendance":true,"fees":false,"library":false}
    });
}

public function down(): void
{
    Schema::table('plans', function (Blueprint $table) {
        $table->dropColumn('features');
    });
}
};
