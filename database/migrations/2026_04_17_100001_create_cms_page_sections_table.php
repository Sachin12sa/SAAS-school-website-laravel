<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stores per-page / per-section CMS content for each tenant.
     * page_slug examples : home, teachers, events, about, faq, admission,
     *                      gallery, news, admit-card, exam-results, certificates, contact
     * section_key examples: welcome_message, teachers, testimonial, services,
     *                       statistics, cta, options, about, service, admission,
     *                       fields_setting, contact
     */
    public function up(): void
    {
        Schema::create('cms_page_sections', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('page_slug', 60);
            $table->string('section_key', 60);
            $table->json('data')->nullable();   // all form fields stored as JSON
            $table->timestamps();

            $table->unique(['tenant_id', 'page_slug', 'section_key']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'page_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_page_sections');
    }
};
