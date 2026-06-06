<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Coaching center enrollment
            $table->enum('coaching_center', ['none', 'school_coaching', 'external'])
                ->default('none')
                ->nullable()
                ->after('accommodation_type')
                ->comment('Student coaching: none | school_coaching | external');

            // Canteen enrollment (boolean stored as tinyint)
            $table->boolean('canteen_enrolled')
                ->default(false)
                ->nullable()
                ->after('coaching_center')
                ->comment('Whether student is enrolled in school canteen');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['coaching_center', 'canteen_enrolled']);
        });
    }
};
