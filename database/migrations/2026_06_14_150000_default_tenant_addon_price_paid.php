<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * tenant_addons.price_paid was NOT NULL with no default, so any add-on grant that
 * didn't explicitly set it failed with "Field 'price_paid' doesn't have a default
 * value" — surfacing as "cannot add extra add-on" in the super-admin panel.
 * Manual/free grants are price 0, so default the column to 0; also make starts_at
 * nullable so a grant never blocks on a missing timestamp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_addons', function (Blueprint $table) {
            $table->unsignedInteger('price_paid')->default(0)->change();
            $table->dateTime('starts_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('tenant_addons', function (Blueprint $table) {
            $table->unsignedInteger('price_paid')->default(null)->change();
            $table->dateTime('starts_at')->nullable(false)->change();
        });
    }
};
