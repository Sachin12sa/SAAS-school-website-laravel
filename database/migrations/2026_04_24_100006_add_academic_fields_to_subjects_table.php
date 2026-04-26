<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'code')) {
                $table->string('code', 50)->nullable()->after('name');
            }

            if (! Schema::hasColumn('subjects', 'author')) {
                $table->string('author', 120)->nullable()->after('code');
            }

            if (! Schema::hasColumn('subjects', 'theory_credit_hour')) {
                $table->decimal('theory_credit_hour', 5, 2)->default(0)->after('type');
            }

            if (! Schema::hasColumn('subjects', 'practical_credit_hour')) {
                $table->decimal('practical_credit_hour', 5, 2)->default(0)->after('theory_credit_hour');
            }

            if (! Schema::hasColumn('subjects', 'calculate_marks')) {
                $table->boolean('calculate_marks')->default(true)->after('practical_credit_hour');
            }
        });
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            foreach (['calculate_marks', 'practical_credit_hour', 'theory_credit_hour', 'author', 'code'] as $column) {
                if (Schema::hasColumn('subjects', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
