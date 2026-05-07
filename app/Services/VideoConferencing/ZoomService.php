<?php

namespace App\Services\VideoConferencing;

use App\Models\LiveClassProviderSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ZoomService
{
    private string $baseUrl = 'https://api.zoom.us/v2';

    public function createMeeting(array $data, ?LiveClassProviderSetting $setting = null): array
    {
        $credentials = $this->credentials($setting);
        $hostUser = $credentials['host_user'] ?? 'me';

        $response = Http::withToken($this->accessToken($credentials))
            ->acceptJson()
            ->post("{$this->baseUrl}/users/{$hostUser}/meetings", [
                'topic' => $data['title'],
                'type' => 2,
                'start_time' => $data['starts_at']->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
                'duration' => (int) $data['duration_minutes'],
                'timezone' => $data['timezone'],
                'agenda' => $data['remarks'] ?? null,
                'settings' => [
                    'host_video' => true,
                    'participant_video' => true,
                    'join_before_host' => false,
                    'mute_upon_entry' => true,
                    'waiting_room' => true,
                    'approval_type' => 2,
                    'audio' => 'both',
                    'auto_recording' => 'none',
                    'meeting_invitees' => $data['invitees'] ?? [],
                ],
            ]);

        $this->throwIfFailed($response->status(), $response->json() ?: $response->body());

        return $response->json();
    }

    public function deleteMeeting(string $meetingId, ?LiveClassProviderSetting $setting = null): void
    {
        $credentials = $this->credentials($setting);

        $response = Http::withToken($this->accessToken($credentials))
            ->delete("{$this->baseUrl}/meetings/{$meetingId}");

        if (! in_array($response->status(), [200, 204, 404], true)) {
            $this->throwIfFailed($response->status(), $response->json() ?: $response->body());
        }
    }

    private function accessToken(array $credentials): string
    {
        $accountId = $credentials['account_id'] ?? null;
        $clientId = $credentials['client_id'] ?? null;
        $clientSecret = $credentials['client_secret'] ?? null;

        if (! $accountId || ! $clientId || ! $clientSecret) {
            throw new RuntimeException('Zoom Server-to-Server OAuth credentials are not configured.');
        }

        return Cache::remember("zoom_s2s_token:{$accountId}:{$clientId}", 3540, function () use ($accountId, $clientId, $clientSecret) {
            $response = Http::asForm()
                ->withBasicAuth($clientId, $clientSecret)
                ->post('https://zoom.us/oauth/token', [
                    'grant_type' => 'account_credentials',
                    'account_id' => $accountId,
                ]);

            $this->throwIfFailed($response->status(), $response->json() ?: $response->body());

            return (string) $response->json('access_token');
        });
    }

    private function credentials(?LiveClassProviderSetting $setting): array
    {
        $credentials = $setting?->credentials ?? [];

        return array_filter([
            'account_id' => $credentials['account_id'] ?? config('services.zoom.account_id'),
            'client_id' => $credentials['client_id'] ?? config('services.zoom.client_id'),
            'client_secret' => $credentials['client_secret'] ?? config('services.zoom.client_secret'),
            'webhook_secret' => $credentials['webhook_secret'] ?? config('services.zoom.webhook_secret'),
            'host_user' => $credentials['host_user'] ?? config('services.zoom.host_user', 'me'),
        ], fn ($value) => $value !== null && $value !== '');
    }

    private function throwIfFailed(int $status, mixed $body): void
    {
        if ($status >= 200 && $status < 300) {
            return;
        }

        throw new RuntimeException('Zoom API Error: ' . (is_string($body) ? $body : json_encode($body)));
    }
}
