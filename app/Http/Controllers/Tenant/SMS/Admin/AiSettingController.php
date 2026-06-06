<?php

namespace App\Http\Controllers\Tenant\SMS\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\SiteSetting;
use App\Notifications\SchoolAlertNotification;
use App\Services\AI\AIFeatures;
use App\Services\AI\MorningBriefingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        // Determine the active provider. Empty string = no preference = Groq default.
        $savedProvider = SiteSetting::get('ai_provider', '') ?: '';
        // If a paid provider was saved but the add-on lapsed, fall back to default.
        if (in_array($savedProvider, ['openai', 'claude']) && ! in_array($savedProvider, $allowedProviders, strict: true)) {
            $savedProvider = '';
        }
        // Groq (default/empty) and Gemini are both free — show the green free banner.
        $isGroqDefault = in_array($savedProvider, ['', 'groq', 'gemini']);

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
            'settings', 'limits', 'hasAi', 'usage', 'allowedProviders', 'isGroqDefault', 'savedProvider'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'ai_consent_given'       => ['nullable', 'in:true,false'],
            'ai_provider'            => ['nullable', 'in:,groq,gemini,openai,claude'], // empty = use default (Groq)
            'ai_language'            => ['nullable', 'string', 'max:30'],
            'ai_tone'                => ['nullable', 'in:formal,friendly,simple'],

            // Morning Briefing
            'ai_briefing_enabled'    => ['nullable', 'in:0,1'],
            'ai_briefing_time_1'     => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'ai_briefing_time_2'     => ['nullable', 'regex:/^\d{2}:\d{2}$/', 'different:ai_briefing_time_1'],
            'ai_briefing_timezone'   => ['nullable', 'string', 'max:60',
                                          'in:' . implode(',', \DateTimeZone::listIdentifiers())],
            'ai_briefing_recipient'  => ['nullable', 'in:admin,all_staff'],
        ]);

        // Checkbox: sends 'true' when checked, nothing when unchecked
        $validated['ai_consent_given'] = ($validated['ai_consent_given'] ?? '') === 'true'
            ? 'true'
            : 'false';

        // Toggle: checkbox sends '1', nothing when unchecked
        $validated['ai_briefing_enabled'] = ($validated['ai_briefing_enabled'] ?? '') === '1' ? '1' : '0';

        // Clear optional 2nd slot if empty string was submitted
        if (empty($validated['ai_briefing_time_2'])) {
            $validated['ai_briefing_time_2'] = '';
        }

        foreach ($validated as $key => $value) {
            SiteSetting::set($key, $value ?? '');
        }

        // Bust the Redis usage cache so the usage bar refreshes immediately
        Cache::forget('ai:' . tenant('id') . ':usage:' . now()->format('Y-m'));

        return back()->with('success', 'AI settings saved.');
    }

    /**
     * Generate and deliver the morning briefing right now — no cron needed.
     * Useful for testing and for schools who want an on-demand briefing.
     */
    public function sendBriefingNow()
    {
        $briefing = (new MorningBriefingService())->generate();

        if (! $briefing) {
            return response()->json(['status' => false, 'message' => 'Could not generate briefing. Check your AI provider settings.']);
        }

        $notification = new SchoolAlertNotification(
            category: 'ai_briefing',
            title:    $briefing['title'],
            body:     $briefing['body'],
            url:      $briefing['url'],
            icon:     'bi-sun-fill',
            tone:     'info',
            meta:     ['summary' => $briefing['summary']],
        );

        Auth::user()->notify($notification);

        return response()->json(['status' => true, 'message' => 'Morning briefing sent to your notifications!']);
    }
}
