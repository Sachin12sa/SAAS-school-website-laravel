<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('level_enrollments', function (Blueprint $table) {
            // Symbol number = university exam roll number (changes every year/semester)
            // e.g. TU issues "236900021" for each exam season
            $table->string('symbol_number', 50)->nullable()->after('academic_session_id');

            // Index so we can search students by symbol number
            $table->index(['tenant_id', 'symbol_number']);
        });
    }

    public function down(): void
    {
        Schema::table('level_enrollments', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'symbol_number']);
            $table->dropColumn('symbol_number');
        });
    }
};
