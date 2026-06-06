<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admit-card template builder — lets each school design its own exam
 * admit card (header, logo, photo, fields, instructions, signature)
 * and print one per student with their exam schedule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admit_card_templates', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('name', 120);

            // Layout
            $table->string('page_layout', 20)->default('a4_portrait'); // a4_portrait | a4_landscape
            $table->unsignedTinyInteger('cards_per_page')->default(2);  // 1 | 2 | 4
            $table->unsignedSmallInteger('top_space')->default(24);
            $table->unsignedSmallInteger('bottom_space')->default(24);
            $table->unsignedSmallInteger('left_space')->default(24);
            $table->unsignedSmallInteger('right_space')->default(24);

            // Photo
            $table->boolean('show_photo')->default(true);
            $table->string('photo_style', 20)->default('square'); // square | rounded | circle
            $table->unsignedSmallInteger('photo_size')->default(90);

            // Field toggles
            $table->boolean('show_roll_no')->default(true);
            $table->boolean('show_symbol_no')->default(true);
            $table->boolean('show_section')->default(true);
            $table->boolean('show_room')->default(true);
            $table->boolean('show_schedule')->default(true); // subject + date + time table

            // Content
            $table->text('header_content')->nullable();   // school name / address HTML
            $table->text('instructions')->nullable();      // exam rules
            $table->string('signature_label', 80)->default('Exam Controller');

            // Assets
            $table->string('logo_image')->nullable();
            $table->string('background_image')->nullable();
            $table->string('signature_image')->nullable();

            $table->boolean('is_default')->default(false);
            $table->boolean('status')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admit_card_templates');
    }
};
