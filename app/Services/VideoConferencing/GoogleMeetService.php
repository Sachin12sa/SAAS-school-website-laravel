<?php

namespace App\Services\VideoConferencing;

use App\Models\LiveClassProviderSetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleMeetService
{
    public function createMeeting(array $data, ?LiveClassProviderSetting $setting = null): array
    {
        $credentials = $this->credentials($setting);
        $calendarId = $credentials['calendar_id'] ?? 'primary';

        $startsAt = $data['starts_at'];
        $endsAt = $data['ends_at'] ?? $startsAt->copy()->addMinutes((int) $data['duration_minutes']);

        $event = [
            'summary' => $data['title'],
            'description' => $data['remarks'] ?? null,
            'start' => $this->dateTimePayload($startsAt, $data['timezone']),
            'end' => $this->dateTimePayload($endsAt, $data['timezone']),
            'attendees' => $data['invitees'] ?? [],
            'guestsCanInviteOthers' => false,
            'guestsCanModify' => false,
            'guestsCanSeeOtherGuests' => false,
            'conferenceData' => [
                'createRequest' => [
                    'requestId' => 'live-class-' . Str::uuid()->toString(),
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                ],
            ],
        ];

        $response = Http::withToken($this->accessToken($credentials))
            ->acceptJson()
            ->withQueryParameters([
                'conferenceDataVersion' => 1,
                'sendUpdates' => 'none',
            ])
            ->post("https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events", $event);

        if ($response->failed()) {
            throw new RuntimeException('Google Meet Error: ' . $response->body());
        }

        return $response->json();
    }

    private function dateTimePayload(CarbonInterface $dateTime, string $timezone): array
    {
        return [
            'dateTime' => $dateTime->copy()->timezone($timezone)->toRfc3339String(),
            'timeZone' => $timezone,
        ];
    }

    private function accessToken(array $credentials): string
    {
        $clientEmail = $credentials['client_email'] ?? null;
        $privateKey = $credentials['private_key'] ?? null;
        $subject = $credentials['subject'] ?? null;

        if (! $clientEmail || ! $privateKey) {
            throw new RuntimeException('Google service account credentials are not configured.');
        }

        return Cache::remember('google_meet_token:' . sha1($clientEmail . '|' . $subject), 3300, function () use ($clientEmail, $privateKey, $subject) {
            $now = time();
            $claims = [
                'iss' => $clientEmail,
                'scope' => 'https://www.googleapis.com/auth/calendar.events',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ];

            if ($subject) {
                $claims['sub'] = $subject;
            }

            $jwt = $this->jwt($claims, $privateKey);
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->failed()) {
                throw new RuntimeException('Google OAuth Error: ' . $response->body());
            }

            return (string) $response->json('access_token');
        });
    }

    private function jwt(array $claims, string $privateKey): string
    {
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $segments = [
            $this->base64Url(json_encode($header, JSON_THROW_ON_ERROR)),
            $this->base64Url(json_encode($claims, JSON_THROW_ON_ERROR)),
        ];

        $key = str_replace('\n', "\n", $privateKey);
        $signature = '';

        if (! openssl_sign(implode('.', $segments), $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Unable to sign Google service account JWT.');
        }

        $segments[] = $this->base64Url($signature);

        return implode('.', $segments);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function credentials(?LiveClassProviderSetting $setting): array
    {
        $credentials = $setting?->credentials ?? [];

        return array_filter([
            'client_email' => $credentials['client_email'] ?? config('services.google_meet.client_email'),
            'private_key' => $credentials['private_key'] ?? config('services.google_meet.private_key'),
            'subject' => $credentials['subject'] ?? config('services.google_meet.subject'),
            'calendar_id' => $credentials['calendar_id'] ?? config('services.google_meet.calendar_id', 'primary'),
        ], fn ($value) => $value !== null && $value !== '');
    }
}
