<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('certificate_templates')) {
            return;
        }

        Schema::table('certificate_templates', function (Blueprint $table) {
            if (! Schema::hasColumn('certificate_templates', 'template_style')) {
                $table->string('template_style', 30)->default('classic')->after('content');
            }
            if (! Schema::hasColumn('certificate_templates', 'accent_color')) {
                $table->string('accent_color', 20)->default('#0f9f8f')->after('template_style');
            }
            if (! Schema::hasColumn('certificate_templates', 'text_color')) {
                $table->string('text_color', 20)->default('#172033')->after('accent_color');
            }
            if (! Schema::hasColumn('certificate_templates', 'font_family')) {
                $table->string('font_family', 30)->default('serif')->after('text_color');
            }
            if (! Schema::hasColumn('certificate_templates', 'border_style')) {
                $table->string('border_style', 30)->default('double')->after('font_family');
            }
            if (! Schema::hasColumn('certificate_templates', 'background_opacity')) {
                $table->unsignedTinyInteger('background_opacity')->default(18)->after('border_style');
            }
        });
    }

    public function down(): void
    {
        // Non-destructive for older installations.
    }
};
