<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marksheet_templates')) {
            return;
        }

        Schema::table('marksheet_templates', function (Blueprint $table) {
            foreach (['left_signature', 'middle_signature', 'right_signature', 'logo_image', 'background_image'] as $column) {
                if (! Schema::hasColumn('marksheet_templates', $column)) {
                    $table->string($column)->nullable()->after('footer_content');
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('marksheet_templates')) {
            return;
        }

        Schema::table('marksheet_templates', function (Blueprint $table) {
            foreach (['background_image', 'logo_image', 'right_signature', 'middle_signature', 'left_signature'] as $column) {
                if (Schema::hasColumn('marksheet_templates', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
