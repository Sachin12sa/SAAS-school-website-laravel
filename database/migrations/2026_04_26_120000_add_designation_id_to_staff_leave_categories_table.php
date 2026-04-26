<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_leave_categories', function (Blueprint $table) {
            $table->unsignedBigInteger('designation_id')->nullable()->after('tenant_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('staff_leave_categories', function (Blueprint $table) {
            $table->dropColumn('designation_id');
        });
    }
};
