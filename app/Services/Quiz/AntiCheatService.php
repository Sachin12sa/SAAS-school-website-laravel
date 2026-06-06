<?php

namespace App\Services\Quiz;

use App\Models\Quiz\QuizAttempt;
use App\Models\Quiz\QuizEvent;

class AntiCheatService
{
    public function record(QuizAttempt $attempt, string $eventType, array $payload = []): QuizEvent
    {
        $event = QuizEvent::create([
            'tenant_id' => tenant('id'),
            'attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'event_type' => $eventType,
            'payload_json' => $payload,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 1000),
        ]);

        $suspiciousEvents = ['tab_hidden', 'window_blur', 'devtools_suspected', 'app_paused', 'app_inactive', 'app_hidden'];
        if (in_array($eventType, $suspiciousEvents, true)) {
            $count = QuizEvent::where('attempt_id', $attempt->id)
                ->whereIn('event_type', $suspiciousEvents)
                ->count();

            if ($count >= 3) {
                $flags = $attempt->flags_json ?? [];
                $flags[] = 'repeated_focus_loss';
                $attempt->update([
                    'is_flagged' => true,
                    'flags_json' => array_values(array_unique($flags)),
                ]);
            }
        }

        return $event;
    }
}
