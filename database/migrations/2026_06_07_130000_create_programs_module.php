<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamic Academics / Programs CMS module (website).
 *
 * NOTE: tables are prefixed `cms_` to avoid colliding with the Higher-Ed
 * `programs` table (App\Models\HigherEd\Program), which is unrelated.
 *
 *  - cms_programs          : a website program (Primary Level, +2 Science, …)
 *  - cms_partners          : learning / co-curricular partners
 *  - cms_program_partner   : which partners appear on which program
 *  - cms_galleries         : + program_id + main_gallery  (album → program link)
 *  - cms_gallery_images    : + media_type + video_url + is_visible
 *
 * Additive only — existing galleries keep working (program_id = null).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_programs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->string('slug');
            $table->enum('level_group', ['school', 'college'])->default('school');
            $table->string('badge')->nullable();
            $table->text('summary')->nullable();
            $table->text('welcome_intro')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('accent_color', 20)->nullable();
            $table->json('content')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->boolean('show_on_home')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug']);
        });

        Schema::create('cms_partners', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->enum('category', ['academic', 'co_curricular'])->default('academic');
            $table->string('url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_program_partner', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('program_id')->constrained('cms_programs')->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained('cms_partners')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unique(['program_id', 'partner_id']);
        });

        Schema::table('cms_galleries', function (Blueprint $table) {
            if (! Schema::hasColumn('cms_galleries', 'program_id')) {
                $table->unsignedBigInteger('program_id')->nullable()->after('category_id')->index();
            }
            if (! Schema::hasColumn('cms_galleries', 'main_gallery')) {
                $table->boolean('main_gallery')->default(true)->after('program_id');
            }
        });

        Schema::table('cms_gallery_images', function (Blueprint $table) {
            if (! Schema::hasColumn('cms_gallery_images', 'media_type')) {
                $table->string('media_type', 10)->default('image')->after('gallery_id');
            }
            if (! Schema::hasColumn('cms_gallery_images', 'video_url')) {
                $table->string('video_url')->nullable()->after('image_path');
            }
            if (! Schema::hasColumn('cms_gallery_images', 'is_visible')) {
                $table->boolean('is_visible')->default(true)->after('video_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cms_gallery_images', function (Blueprint $table) {
            foreach (['media_type', 'video_url', 'is_visible'] as $col) {
                if (Schema::hasColumn('cms_gallery_images', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('cms_galleries', function (Blueprint $table) {
            foreach (['program_id', 'main_gallery'] as $col) {
                if (Schema::hasColumn('cms_galleries', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('cms_program_partner');
        Schema::dropIfExists('cms_partners');
        Schema::dropIfExists('cms_programs');
    }
};
