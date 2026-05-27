<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Central SMS dispatcher.
 *
 * Supported drivers (SMS_DRIVER in .env):
 *   log     → writes to laravel.log (default, safe for local dev)
 *   sparrow → Sparrow SMS Nepal  (sparrowsms.com)
 *   aakash  → Aakash SMS Nepal   (aakashsms.com)
 *   http    → Generic HTTP POST  (legacy / custom providers)
 */
class SmsGateway
{
    public function send(string $phone, string $message): void
    {
        $driver = config('services.sms.driver', 'log');

        match ($driver) {
            'log'     => $this->sendLog($phone, $message),
            'sparrow' => $this->sendSparrow($phone, $message),
            'aakash'  => $this->sendAakash($phone, $message),
            'http'    => $this->sendHttp($phone, $message),
            default   => throw new RuntimeException("Unsupported SMS driver [{$driver}]."),
        };
    }

    // ── Log driver (local dev) ────────────────────────────────────────────────
    private function sendLog(string $phone, string $message): void
    {
        Log::info('[SMS] Message logged (not sent).', [
            'phone'   => $phone,
            'message' => $message,
        ]);
    }

    // ── Sparrow SMS Nepal ─────────────────────────────────────────────────────
    // Docs: https://doc.sparrowsms.com
    // Token: Dashboard → Tools → API
    private function sendSparrow(string $phone, string $message): void
    {
        $token = config('services.sms.sparrow.token');

        if (! $token) {
            Log::warning('[SMS] Sparrow token not configured.');
            return;
        }

        $response = Http::timeout(10)->post('https://api.sparrowsms.com/v2/sms/', [
            'token'   => $token,
            'from'    => config('services.sms.sparrow.from', 'VidyaSetu'),
            'to'      => $this->nepaliNumber($phone),
            'text'    => $message,
        ]);

        $data = $response->json();

        // Sparrow returns response_code 200 on success
        if (($data['response_code'] ?? null) !== 200) {
            Log::warning('[SMS] Sparrow send failed.', [
                'phone'    => $phone,
                'response' => $data,
            ]);
        }
    }

    // ── Aakash SMS Nepal ──────────────────────────────────────────────────────
    // Docs: https://sms.aakashsms.com/api-doc
    // Auth token: Dashboard → API Credentials
    private function sendAakash(string $phone, string $message): void
    {
        $authToken = config('services.sms.aakash.auth_token');

        if (! $authToken) {
            Log::warning('[SMS] Aakash auth_token not configured.');
            return;
        }

        $response = Http::timeout(10)
            ->post('https://sms.aakashsms.com/sms/v3/send/', [
                'auth_token' => $authToken,
                'to'         => $this->nepaliNumber($phone),
                'text'       => $message,
            ]);

        if (! $response->successful()) {
            Log::warning('[SMS] Aakash send failed.', [
                'phone'  => $phone,
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
        }
    }

    // ── Generic HTTP driver (legacy / custom) ─────────────────────────────────
    private function sendHttp(string $phone, string $message): void
    {
        $url = config('services.sms.url');
        if (! $url) {
            throw new RuntimeException('SMS_API_URL is not configured.');
        }

        $request = Http::acceptJson();
        if ($token = config('services.sms.token')) {
            $request = $request->withToken($token);
        }

        $request->post($url, [
            config('services.sms.to_param', 'to')           => $phone,
            config('services.sms.message_param', 'message') => $message,
        ])->throw();
    }

    /**
     * Normalise any Nepali phone number to international format: 977XXXXXXXXXX
     * Accepts: 9841XXXXXX, 977-9841XXXXXX, +977 9841XXXXXX
     */
    private function nepaliNumber(string $phone): string
    {
        // Strip everything except digits
        $digits = preg_replace('/\D/', '', $phone);

        // Remove leading country code if present
        if (str_starts_with($digits, '977')) {
            $digits = substr($digits, 3);
        }

        // Strip leading zero
        $digits = ltrim($digits, '0');

        return '977' . $digits;
    }
}
