<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exam_terms')) {
            Schema::create('exam_terms', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->unsignedTinyInteger('sort_order')->default(0);
                $table->boolean('status')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('exam_terms') && DB::table('exam_terms')->count() === 0) {
            $now = now();
            DB::table('exam_terms')->insert([
                ['name' => 'First Term', 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Second Term', 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Final Term', 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (Schema::hasTable('exams')) {
            Schema::table('exams', function (Blueprint $table) {
                if (! Schema::hasColumn('exams', 'exam_term_id')) {
                    $table->unsignedBigInteger('exam_term_id')->nullable()->after('name');
                }
                if (! Schema::hasColumn('exams', 'exam_type')) {
                    $table->string('exam_type', 40)->default('neb_grade')->after('exam_term_id');
                }
                if (! Schema::hasColumn('exams', 'mark_distribution')) {
                    $table->string('mark_distribution')->nullable()->after('exam_type');
                }
                if (! Schema::hasColumn('exams', 'is_publish')) {
                    $table->boolean('is_publish')->default(false)->after('note');
                }
            });
        }

        if (! Schema::hasTable('marksheet_templates')) {
            Schema::create('marksheet_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('page_layout', 20)->default('a4_portrait');
                $table->string('photo_style', 20)->default('square');
                $table->unsignedSmallInteger('photo_size')->default(120);
                $table->unsignedSmallInteger('top_space')->default(20);
                $table->unsignedSmallInteger('bottom_space')->default(20);
                $table->unsignedSmallInteger('left_space')->default(20);
                $table->unsignedSmallInteger('right_space')->default(20);
                $table->text('header_content')->nullable();
                $table->text('footer_content')->nullable();
                $table->json('enabled_sections')->nullable();
                $table->boolean('status')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('marksheet_templates');
        Schema::dropIfExists('exam_terms');
    }
};
