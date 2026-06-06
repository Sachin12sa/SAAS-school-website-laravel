<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            if (! Schema::hasColumn('quiz_questions', 'question_image_path')) {
                $table->string('question_image_path')->nullable()->after('question_html');
            }

            if (! Schema::hasColumn('quiz_questions', 'question_image_url')) {
                $table->string('question_image_url', 2048)->nullable()->after('question_image_path');
            }

            if (! Schema::hasColumn('quiz_questions', 'question_image_alt')) {
                $table->string('question_image_alt')->nullable()->after('question_image_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            foreach (['question_image_alt', 'question_image_url', 'question_image_path'] as $column) {
                if (Schema::hasColumn('quiz_questions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
