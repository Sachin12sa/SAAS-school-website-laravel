<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsGateway
{
    public function send(string $phone, string $message): void
    {
        $driver = config('services.sms.driver', 'log');

        if ($driver === 'log') {
            Log::info('SMS message queued through log driver.', [
                'phone' => $phone,
                'message' => $message,
            ]);

            return;
        }

        if ($driver !== 'http') {
            throw new RuntimeException("Unsupported SMS driver [{$driver}].");
        }

        $url = config('services.sms.url');
        if (! $url) {
            throw new RuntimeException('SMS_API_URL is not configured.');
        }

        $request = Http::acceptJson();
        if ($token = config('services.sms.token')) {
            $request = $request->withToken($token);
        }

        $response = $request->post($url, [
            config('services.sms.to_param', 'to') => $phone,
            config('services.sms.message_param', 'message') => $message,
        ]);

        $response->throw();
    }
}
