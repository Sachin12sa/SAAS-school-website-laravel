<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->string('mode')->default('bulk')->after('status'); // 'classwise' | 'bulk'
            $table->unsignedBigInteger('mapped_class_id')->nullable()->after('mode');
            $table->unsignedBigInteger('mapped_section_id')->nullable()->after('mapped_class_id');
            $table->json('csv_class_pairs')->nullable()->after('mapped_section_id'); // unique pairs from CSV
            $table->json('class_mapping')->nullable()->after('csv_class_pairs');     // "Grade 1|A" → {class_id, section_id}
        });
    }

    public function down(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->dropColumn(['mode', 'mapped_class_id', 'mapped_section_id', 'csv_class_pairs', 'class_mapping']);
        });
    }
};
