<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Knowledge base entries for the AI Knowledge Base feature (Max plan).
 *
 * Schools add their own policies, rules, FAQs, and procedures here.
 * The AI Q&A reads all active entries for the tenant and answers
 * questions based on them — no vector database needed for testing phase.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_knowledge_entries', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id', 36)->index();
            $table->string('title', 255);
            $table->string('category', 100)->nullable(); // fees, attendance, rules, hr, general
            $table->text('content');                     // policy / FAQ / procedure text
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_knowledge_entries');
    }
};
