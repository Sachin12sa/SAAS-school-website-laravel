<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AI Model Policy table — Super Admin controlled.
 *
 * Defines which AI providers are active, their credit weights,
 * per-day request caps, and which quality tier they belong to.
 *
 * Schools never see provider names.
 * They pick a quality tier (standard/enhanced/premium).
 * The policy engine maps tier → cheapest available enabled provider.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_model_policies', function (Blueprint $table) {
            $table->id();

            // Provider slug (groq / gemini / openai / claude)
            $table->string('provider', 20)->unique();

            // Human-readable name shown only in super admin panel
            $table->string('display_name', 60);

            // Model slug used in API calls — mirrors AIFeatures::DEFAULT_MODELS
            $table->string('model_key', 100);

            // Quality tier schools see: standard | enhanced | premium
            $table->string('quality_tier', 20)->default('standard');

            // Credit cost per successful API call.
            // School daily credit budget is consumed by this amount each call.
            $table->unsignedTinyInteger('credit_weight')->default(1);

            // Optional per-provider hard cap (across ALL tenants combined per day).
            // NULL = no cap enforced at policy level (relies on provider's own limits).
            $table->unsignedInteger('daily_global_limit')->nullable()
                ->comment('Max calls across all schools per day. NULL = unlimited.');

            // Super admin can disable a provider without deleting the row.
            $table->boolean('enabled')->default(true);

            // Routing priority within a tier (lower = preferred).
            // If multiple providers share a tier and the preferred one is full/down,
            // fall through to the next by priority.
            $table->unsignedTinyInteger('priority')->default(10);

            $table->timestamps();
        });

        // ── Seed sensible defaults ─────────────────────────────────────────────
        DB::table('ai_model_policies')->insert([
            [
                'provider'           => 'groq',
                'display_name'       => 'Groq (Llama 3.3 70B)',
                'model_key'          => 'llama-3.3-70b-versatile',
                'quality_tier'       => 'standard',
                'credit_weight'      => 1,
                'daily_global_limit' => null,
                'enabled'            => true,
                'priority'           => 1,
                'created_at'         => now(),
                'updated_at'         => now(),
            ],
            [
                'provider'           => 'gemini',
                'display_name'       => 'Gemini 2.5 Flash',
                'model_key'          => 'gemini-2.5-flash',
                'quality_tier'       => 'enhanced',
                'credit_weight'      => 3,
                'daily_global_limit' => 400,   // Gemini free-tier: 500 RPD — keep 100 buffer
                'enabled'            => true,
                'priority'           => 1,
                'created_at'         => now(),
                'updated_at'         => now(),
            ],
            [
                'provider'           => 'openai',
                'display_name'       => 'GPT-4o Mini',
                'model_key'          => 'gpt-4o-mini',
                'quality_tier'       => 'premium',
                'credit_weight'      => 8,
                'daily_global_limit' => 200,
                'enabled'            => true,
                'priority'           => 1,
                'created_at'         => now(),
                'updated_at'         => now(),
            ],
            [
                'provider'           => 'claude',
                'display_name'       => 'Claude 3.5 Haiku',
                'model_key'          => 'claude-3-5-haiku-20241022',
                'quality_tier'       => 'premium',
                'credit_weight'      => 10,
                'daily_global_limit' => 100,
                'enabled'            => false,  // Enable once Anthropic key is funded
                'priority'           => 2,
                'created_at'         => now(),
                'updated_at'         => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_model_policies');
    }
};
