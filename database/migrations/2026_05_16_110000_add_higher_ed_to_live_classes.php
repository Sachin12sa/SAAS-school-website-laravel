<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_classes', function (Blueprint $table) {
            $table->unsignedBigInteger('program_id')->nullable()->after('section_id');
            $table->unsignedBigInteger('batch_id')->nullable()->after('program_id');
            $table->string('he_mode', 20)->nullable()->after('batch_id'); // 'higher_ed' or null
        });

        // Make class_id nullable to allow pure HE live classes
        Schema::table('live_classes', function (Blueprint $table) {
            $table->unsignedBigInteger('class_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('live_classes', function (Blueprint $table) {
            $table->dropColumn(['program_id', 'batch_id', 'he_mode']);
            $table->unsignedBigInteger('class_id')->nullable(false)->change();
        });
    }
};
