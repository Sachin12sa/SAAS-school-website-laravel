<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\SiteSetting;
use App\Services\AI\AIFeatures;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Manages the AI settings page for school admins.
 *
 * Routes:
 *   GET  admin.settings.ai         → edit()
 *   POST admin.settings.ai.update  → update()
 */
class AiSettingController extends Controller
{
    public function edit()
    {
        $settings = SiteSetting::pluck('value', 'key')->toArray();

        // Basic AI features (Groq) are now free for every school.
        $hasAi = true;

        $allowedProviders = AIFeatures::allowedProviders(tenant('id'));

        // Determine whether the school is using Groq (free) or a paid provider.
        $savedProvider = SiteSetting::get('ai_provider', 'groq') ?: 'groq';
        $isGroqDefault = $savedProvider === 'groq'
            || ! in_array($savedProvider, $allowedProviders, strict: true);

        // ── This month's usage ────────────────────────────────────────────────
        $row   = AiUsageLog::successful()->thisMonth()
            ->selectRaw('COUNT(*) as generations, COALESCE(SUM(total_tokens),0) as tokens, COALESCE(SUM(estimated_cost),0.00) as cost')
            ->first();
        $usage = [
            'generations' => (int)   ($row?->generations ?? 0),
            'tokens'      => (int)   ($row?->tokens      ?? 0),
            'cost'        => (float) ($row?->cost        ?? 0),
        ];

        // ── Usage limits for progress bars ────────────────────────────────────
        // Groq schools have unlimited basic-feature generation — display as such.
        // Paid-provider schools see their plan / add-on quota.
        if ($isGroqDefault) {
            $limits = ['generations' => 0, 'tokens' => 0]; // 0 = unlimited display
        } else {
            $slug   = tenant('plan') ?? 'free';
            $limits = AIFeatures::PLAN_LIMITS[$slug] ?? AIFeatures::PLAN_LIMITS['free'];
            if ($limits['generations'] === 0) {
                $limits = AIFeatures::ADDON_LIMITS['ai_starter'];
            }
        }

        return view('tenant.sms.admin.settings.ai', compact(
            'settings', 'limits', 'hasAi', 'usage', 'allowedProviders', 'isGroqDefault'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'ai_consent_given' => ['nullable', 'in:true,false'],
            'ai_provider'      => ['nullable', 'in:claude,openai,groq'],
            'ai_language'      => ['nullable', 'string', 'max:30'],
            'ai_tone'          => ['nullable', 'in:formal,friendly,simple'],
        ]);

        // Checkbox: sends 'true' when checked, nothing when unchecked
        $validated['ai_consent_given'] = ($validated['ai_consent_given'] ?? '') === 'true'
            ? 'true'
            : 'false';

        foreach ($validated as $key => $value) {
            SiteSetting::set($key, $value ?? '');
        }

        // Bust the Redis usage cache so the usage bar refreshes immediately
        Cache::forget('ai:' . tenant('id') . ':usage:' . now()->format('Y-m'));

        return back()->with('success', 'AI settings saved.');
    }
}
