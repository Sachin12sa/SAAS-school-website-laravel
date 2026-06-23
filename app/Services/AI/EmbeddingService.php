<?php

namespace App\Services\AI;

use App\Models\AiKnowledgeEntry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Turns text into a vector embedding via Google Gemini's free embeddings API,
 * so the AI Knowledge Base can be searched by *meaning* (cosine similarity) and
 * not just keyword overlap.
 *
 * Reuses the existing GEMINI_API_KEY — no new credential needed. The default
 * model (text-embedding-004, 768-dim) has a generous free quota.
 *
 * Design contract: EVERY failure path (no key, HTTP error, timeout, malformed
 * body) returns null. Callers (KnowledgeRetriever) treat null as "no embedding"
 * and fall back to TF-IDF ranking — so embeddings are a pure, opt-in upgrade and
 * an outage never breaks search or KB answers.
 *
 * Endpoint: POST .../models/{model}:embedContent?key={KEY}
 *   body     {"content":{"parts":[{"text":"..."}]}}
 *   response {"embedding":{"values":[0.0123, -0.045, ...]}}
 */
class EmbeddingService
{
    private const BASE_URL     = 'https://generativelanguage.googleapis.com/v1beta/models';
    private const TIMEOUT_SECS = 20;
    private const MAX_CHARS    = 8000;   // generous; KB entries are capped at 5000 anyway

    /** Is embedding available? (Gemini key configured.) */
    public function enabled(): bool
    {
        return ! empty(config('services.gemini.key'));
    }

    public function model(): string
    {
        return (string) config('services.gemini.embedding_model', 'text-embedding-004');
    }

    /**
     * Embed a single string → array of floats, or null when unavailable/failed.
     */
    public function embed(string $text): ?array
    {
        $text = trim($text);
        if ($text === '' || ! $this->enabled()) {
            return null;
        }

        $apiKey = config('services.gemini.key');
        $url    = self::BASE_URL . '/' . $this->model() . ':embedContent?key=' . $apiKey;

        try {
            $response = Http::timeout(self::TIMEOUT_SECS)->post($url, [
                'content' => ['parts' => [['text' => mb_substr($text, 0, self::MAX_CHARS)]]],
            ]);

            if ($response->failed()) {
                Log::warning('EmbeddingService: Gemini HTTP failure', [
                    'status' => $response->status(),
                    'error'  => $response->json('error.message', 'HTTP ' . $response->status()),
                ]);
                return null;
            }

            $values = $response->json('embedding.values');

            if (! is_array($values) || $values === []) {
                Log::warning('EmbeddingService: empty embedding in response');
                return null;
            }

            return array_map('floatval', array_values($values));
        } catch (\Throwable $e) {
            Log::warning('EmbeddingService: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Generate + persist the embedding for a KB entry (best-effort).
     * Returns true if stored. Never throws — the entry is already saved by now.
     */
    public function embedEntry(AiKnowledgeEntry $entry): bool
    {
        $vector = $this->embed(trim(((string) $entry->title) . "\n" . ((string) $entry->content)));

        if ($vector === null) {
            return false;
        }

        $entry->forceFill([
            'embedding'       => $vector,
            'embedding_model' => $this->model(),
            'embedded_at'     => now(),
        ])->save();

        return true;
    }

    /**
     * Cosine similarity of two vectors in [-1, 1] (1 = identical direction).
     * Compares over the shorter length; returns 0 for empty/zero vectors.
     */
    public static function cosine(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        if ($n === 0) {
            return 0.0;
        }

        $dot = 0.0;
        $magA = 0.0;
        $magB = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $x = (float) $a[$i];
            $y = (float) $b[$i];
            $dot  += $x * $y;
            $magA += $x * $x;
            $magB += $y * $y;
        }

        if ($magA <= 0.0 || $magB <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($magA) * sqrt($magB));
    }
}
