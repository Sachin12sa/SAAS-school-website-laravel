<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a visual `style` theme + accent colour to admit card templates so the
 * built-in presets can each render a distinct premium look.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admit_card_templates', function (Blueprint $table) {
            if (!Schema::hasColumn('admit_card_templates', 'style')) {
                $table->string('style', 30)->default('classic')->after('name'); // classic|modern|elegant|official|compact
            }
            if (!Schema::hasColumn('admit_card_templates', 'accent_color')) {
                $table->string('accent_color', 16)->default('#0f172a')->after('style');
            }
        });
    }

    public function down(): void
    {
        Schema::table('admit_card_templates', function (Blueprint $table) {
            foreach (['style', 'accent_color'] as $c) {
                if (Schema::hasColumn('admit_card_templates', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
