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
    if (! Schema::hasColumn('plans', 'features')) {
        Schema::table('plans', function (Blueprint $table) {
            $table->json('features')->nullable()->after('price');
            // Will store: {"sms":true,"attendance":true,"fees":false,"library":false}
        });
    }
}

public function down(): void
{
    // The base plans migration now owns this column for fresh installs.
    // Keep this rollback non-destructive so it does not remove that column.
}
};
