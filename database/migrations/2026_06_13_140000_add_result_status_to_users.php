<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-student result visibility flag (1 = results visible on the public
     * exam-results portal, 0 = hidden). Toggled from the student list.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'result_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->tinyInteger('result_status')->default(1)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'result_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('result_status');
            });
        }
    }
};
