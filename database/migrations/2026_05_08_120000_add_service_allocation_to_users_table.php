<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('transport_mode', ['bus', 'walking', 'dropped_by_parent', 'personal_vehicle', 'other'])
                ->nullable()
                ->default(null)
                ->after('status');
            $table->enum('accommodation_type', ['hostel', 'day_scholar', 'boarding', 'other'])
                ->nullable()
                ->default(null)
                ->after('transport_mode');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['transport_mode', 'accommodation_type']);
        });
    }
};
