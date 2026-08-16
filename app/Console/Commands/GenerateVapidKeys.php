<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Generate a VAPID key pair for Web Push notifications.
 *
 * Usage:  php artisan webpush:vapid
 *
 * Requires the openssl extension (bundled with PHP on all platforms).
 * Outputs the two keys and offers to append them to your .env file.
 */
class GenerateVapidKeys extends Command
{
    protected $signature   = 'webpush:vapid {--show : Print keys only, do not write to .env}';
    protected $description = 'Generate a VAPID public/private key pair for browser Web Push';

    public function handle(): int
    {
        if (! extension_loaded('openssl')) {
            $this->error('The openssl PHP extension is required to generate VAPID keys.');
            return self::FAILURE;
        }

        // Generate an EC P-256 key pair
        $key = openssl_pkey_new([
            'curve_name'       => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);

        if (! $key) {
            $this->error('openssl_pkey_new() failed: ' . openssl_error_string());
            return self::FAILURE;
        }

        $details    = openssl_pkey_get_details($key);
        $privateKey = $details['ec']['d'] ?? null;
        $publicKey  = $details['ec']['pub'] ?? null;

        if (! $privateKey || ! $publicKey) {
            $this->error('Could not extract key material from the generated key pair.');
            return self::FAILURE;
        }

        $publicB64  = rtrim(strtr(base64_encode($publicKey),  '+/', '-_'), '=');
        $privateB64 = rtrim(strtr(base64_encode($privateKey), '+/', '-_'), '=');

        $this->info('VAPID key pair generated successfully.');
        $this->newLine();
        $this->line('<fg=cyan>VAPID_PUBLIC_KEY=</>');
        $this->line($publicB64);
        $this->newLine();
        $this->line('<fg=cyan>VAPID_PRIVATE_KEY=</>');
        $this->line($privateB64);
        $this->newLine();

        if ($this->option('show')) {
            return self::SUCCESS;
        }

        $envPath = base_path('.env');

        if (! file_exists($envPath)) {
            $this->warn('.env file not found — keys were NOT written. Add them manually.');
            return self::SUCCESS;
        }

        if ($this->confirm('Write keys to your .env file now?', true)) {
            $env = file_get_contents($envPath);

            // Replace existing blank entries or append at end
            foreach ([
                'VAPID_PUBLIC_KEY'  => $publicB64,
                'VAPID_PRIVATE_KEY' => $privateB64,
            ] as $envKey => $value) {
                if (preg_match('/^' . $envKey . '=/m', $env)) {
                    $env = preg_replace('/^' . $envKey . '=.*/m', "{$envKey}={$value}", $env);
                } else {
                    $env .= PHP_EOL . "{$envKey}={$value}";
                }
            }

            file_put_contents($envPath, $env);
            $this->info('Keys written to .env ✓');
            $this->comment('Remember to run "php artisan config:clear" if you have a config cache.');
        }

        return self::SUCCESS;
    }
}
