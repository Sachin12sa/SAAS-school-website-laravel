<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            // AI-detected column mapping: {"0":"name","1":"last_name","2":"dob",...}
            $table->json('column_mapping')->nullable()->after('class_mapping');
            // AI quality analysis: {issues:[...], suggestions:[...], preview:[...]}
            $table->json('ai_analysis')->nullable()->after('column_mapping');
            // True once admin has confirmed the AI column mapping
            $table->boolean('column_map_confirmed')->default(false)->after('ai_analysis');
        });
    }

    public function down(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->dropColumn(['column_mapping', 'ai_analysis', 'column_map_confirmed']);
        });
    }
};
