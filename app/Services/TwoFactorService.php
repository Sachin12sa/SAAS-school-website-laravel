<?php

namespace App\Services;

/**
 * Time-based One-Time Password (TOTP, RFC 6238) for two-factor auth.
 *
 * Self-contained — no external package — so it works offline and adds no
 * dependency. Compatible with Google Authenticator / Authy / Microsoft
 * Authenticator (SHA1, 30s period, 6 digits, base32 secret).
 */
class TwoFactorService
{
    private const PERIOD = 30;
    private const DIGITS = 6;
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; // RFC 4648 base32

    /** Random base32 secret. 32 chars = 160 bits of entropy. */
    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    /**
     * Verify a user-supplied code, tolerating +/- $window time steps for clock
     * drift. $timestamp is injectable for testing. Constant-time compare.
     */
    public function verify(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $code = preg_replace('/\D/', '', $code);
        if (! preg_match('/^\d{'.self::DIGITS.'}$/', (string) $code)) {
            return false;
        }

        $counter = intdiv($timestamp ?? time(), self::PERIOD);

        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->codeForCounter($secret, $counter + $i), $code)) {
                return true;
            }
        }

        return false;
    }

    /** The current code for a secret — used by tests and previews. */
    public function codeAt(string $secret, ?int $timestamp = null): string
    {
        return $this->codeForCounter($secret, intdiv($timestamp ?? time(), self::PERIOD));
    }

    /** otpauth:// URI an authenticator app reads from the QR / manual entry. */
    public function otpauthUri(string $secret, string $accountLabel, string $issuer = 'Shikshara'): string
    {
        $label = rawurlencode($issuer).':'.rawurlencode($accountLabel);
        $query = http_build_query([
            'secret'    => $secret,
            'issuer'    => $issuer,
            'algorithm' => 'SHA1',
            'digits'    => self::DIGITS,
            'period'    => self::PERIOD,
        ]);

        return "otpauth://totp/{$label}?{$query}";
    }

    /** One-time recovery codes, e.g. "A1B2-C3D4". */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(2)).'-'.bin2hex(random_bytes(2)));
        }

        return $codes;
    }

    /** Group the secret into 4-char blocks for easier manual entry. */
    public function formatSecret(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    private function codeForCounter(string $secret, int $counter): string
    {
        $key = $this->base32Decode($secret);
        // 8-byte big-endian counter (high 32 bits are zero for current time).
        $binCounter = pack('N', 0).pack('N', $counter);
        $hash = hash_hmac('sha1', $binCounter, $key, true);

        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $value  = (unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF);
        $code   = $value % (10 ** self::DIGITS);

        return str_pad((string) $code, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $b32): string
    {
        $b32 = rtrim(strtoupper($b32), '=');
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        foreach (str_split($b32) as $char) {
            $index = strpos(self::ALPHABET, $char);
            if ($index === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $index;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
