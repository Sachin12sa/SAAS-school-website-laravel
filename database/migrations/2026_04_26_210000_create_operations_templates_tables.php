<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('certificate_templates')) {
            Schema::create('certificate_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('applicable_user', 30)->default('student');
                $table->string('page_layout', 40)->default('A4_landscape');
                $table->string('photo_style', 30)->default('square');
                $table->unsignedInteger('photo_size')->default(100);
                $table->unsignedInteger('top_space')->default(0);
                $table->unsignedInteger('bottom_space')->default(0);
                $table->unsignedInteger('right_space')->default(0);
                $table->unsignedInteger('left_space')->default(0);
                $table->string('signature_image')->nullable();
                $table->string('logo_image')->nullable();
                $table->string('background_image')->nullable();
                $table->longText('content');
                $table->boolean('status')->default(true);
                $table->boolean('is_delete')->default(false);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        } else {
            Schema::table('certificate_templates', function (Blueprint $table) {
                if (! Schema::hasColumn('certificate_templates', 'status')) {
                    $table->boolean('status')->default(true)->after('content');
                }
                if (! Schema::hasColumn('certificate_templates', 'is_delete')) {
                    $table->boolean('is_delete')->default(false)->after('status');
                }
            });
        }

        if (! Schema::hasTable('id_card_templates')) {
            Schema::create('id_card_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('applicable_user', 30)->default('student');
                $table->decimal('layout_width', 8, 2)->default(85.60);
                $table->decimal('layout_height', 8, 2)->default(54.00);
                $table->string('photo_style', 30)->default('circle');
                $table->unsignedInteger('photo_size')->default(80);
                $table->unsignedInteger('top_space')->default(10);
                $table->unsignedInteger('bottom_space')->default(10);
                $table->unsignedInteger('left_space')->default(10);
                $table->unsignedInteger('right_space')->default(10);
                $table->string('signature_image')->nullable();
                $table->string('logo_image')->nullable();
                $table->string('background_image')->nullable();
                $table->string('accent_color', 20)->default('#1a56a0');
                $table->string('text_color', 20)->default('#ffffff');
                $table->text('extra_content')->nullable();
                $table->boolean('status')->default(true);
                $table->boolean('is_delete')->default(false);
                $table->timestamps();
            });
        } else {
            Schema::table('id_card_templates', function (Blueprint $table) {
                if (! Schema::hasColumn('id_card_templates', 'status')) {
                    $table->boolean('status')->default(true)->after('extra_content');
                }
                if (! Schema::hasColumn('id_card_templates', 'is_delete')) {
                    $table->boolean('is_delete')->default(false)->after('status');
                }
            });
        }
    }

    public function down(): void
    {
        // These tables may already exist in older installations, so rollback is kept non-destructive.
    }
};
