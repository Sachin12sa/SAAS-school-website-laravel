<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Sms\SmsGateway;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendBulkSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Maximum time for one job run (seconds) — large batches take time */
    public int $timeout = 300;

    /** Only attempt once; don't retry on failure */
    public int $tries = 1;

    /**
     * @param  array   $phones    Pre-resolved phone numbers (already filtered)
     * @param  string  $message   SMS body text
     * @param  string  $tenantId  For audit logging
     * @param  int     $sentBy    Admin user id who triggered the bulk send
     */
    public function __construct(
        private readonly array  $phones,
        private readonly string $message,
        private readonly string $tenantId,
        private readonly int    $sentBy,
    ) {}

    public function handle(SmsGateway $gateway): void
    {
        $sent   = 0;
        $failed = 0;

        // Send in batches of 50 with a small pause to avoid provider rate limits
        foreach (array_chunk($this->phones, 50) as $batch) {
            foreach ($batch as $phone) {
                try {
                    $gateway->send($phone, $this->message);
                    $sent++;
                } catch (\Throwable $e) {
                    $failed++;
                    Log::warning('[BulkSMS] Failed to send to ' . $phone, [
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Small breath between batches so we don't hammer the API
            if (count($this->phones) > 50) {
                sleep(1);
            }
        }

        Log::info('[BulkSMS] Batch complete.', [
            'tenant'  => $this->tenantId,
            'sent_by' => $this->sentBy,
            'sent'    => $sent,
            'failed'  => $failed,
            'total'   => count($this->phones),
        ]);
    }
}
