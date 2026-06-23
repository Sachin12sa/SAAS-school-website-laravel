<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6+ : real vector embeddings for the AI Knowledge Base (semantic RAG).
 *
 * Stores each entry's Gemini embedding as a JSON array of floats. We use longText
 * (not a JSON column) on purpose: the vector is never queried in SQL — it is read
 * into PHP and ranked by cosine similarity — so we skip MariaDB 10.4's json_valid
 * CHECK overhead. The Eloquent 'array' cast handles encode/decode at the app layer.
 *
 * Nullable throughout: entries without an embedding fall back to TF-IDF ranking,
 * so this is a zero-downtime, opt-in upgrade (backfill via `php artisan ai:embed-knowledge`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_knowledge_entries', function (Blueprint $table) {
            $table->longText('embedding')->nullable()->after('content');
            $table->string('embedding_model')->nullable()->after('embedding');
            $table->dateTime('embedded_at')->nullable()->after('embedding_model');
        });
    }

    public function down(): void
    {
        Schema::table('ai_knowledge_entries', function (Blueprint $table) {
            $table->dropColumn(['embedding', 'embedding_model', 'embedded_at']);
        });
    }
};
