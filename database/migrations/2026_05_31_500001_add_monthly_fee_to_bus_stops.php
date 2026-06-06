<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Move transport pricing from route level → stop level.
 *
 * WHY:
 *   Students at stops closer to school should pay less than students at
 *   stops far from school. A flat route price is unfair and loses revenue.
 *
 * MIGRATION STRATEGY:
 *   - Add monthly_fee + distance_km to bus_stops (nullable for smooth rollout)
 *   - Keep bus_routes.monthly_fee as a FALLBACK (used when stop has no price)
 *   - Seed: copy existing route.monthly_fee into all stops of that route
 *
 * PRICING PRIORITY (in code):
 *   stop.monthly_fee → route.monthly_fee → 0
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bus_stops', function (Blueprint $table) {
            if (! Schema::hasColumn('bus_stops', 'monthly_fee')) {
                $table->decimal('monthly_fee', 8, 2)->nullable()->after('drop_time')
                    ->comment('Fee for students picked up from this stop. NULL = use route default.');
            }
            if (! Schema::hasColumn('bus_stops', 'distance_km')) {
                $table->decimal('distance_km', 6, 2)->nullable()->after('monthly_fee')
                    ->comment('Distance from school in km — informational');
            }
        });

        // Seed: copy route.monthly_fee into all existing stops of that route
        // so there is no pricing gap after migration
        \Illuminate\Support\Facades\DB::statement("
            UPDATE bus_stops bs
            JOIN bus_routes br ON br.id = bs.bus_route_id
            SET bs.monthly_fee = br.monthly_fee
            WHERE bs.monthly_fee IS NULL AND br.monthly_fee > 0
        ");
    }

    public function down(): void
    {
        Schema::table('bus_stops', function (Blueprint $table) {
            $table->dropColumn(['monthly_fee', 'distance_km']);
        });
    }
};
