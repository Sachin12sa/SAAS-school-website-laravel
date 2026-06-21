<?php

namespace Tests\Unit;

use App\Services\TwoFactorService;
use PHPUnit\Framework\TestCase;

class TwoFactorServiceTest extends TestCase
{
    private TwoFactorService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new TwoFactorService();
    }

    /**
     * Gold standard: RFC 6238 Appendix B test vector for SHA1.
     * Secret ASCII "12345678901234567890" = base32 below; at T=59s (step 1) the
     * 8-digit code is 94287082, so the 6-digit code is 287082. Matching this
     * proves real authenticator apps will accept our codes.
     */
    public function test_matches_rfc6238_vector(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', $this->svc->codeAt($secret, 59));
        $this->assertTrue($this->svc->verify($secret, '287082', 1, 59));
    }

    public function test_rejects_wrong_and_malformed_codes(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertFalse($this->svc->verify($secret, '000000', 1, 59));
        $this->assertFalse($this->svc->verify($secret, 'abcdef', 1, 59));
        $this->assertFalse($this->svc->verify($secret, '12345', 1, 59));   // too short
    }

    public function test_window_tolerates_one_step_of_drift(): void
    {
        $secret = $this->svc->generateSecret();
        $now = 1_700_000_000;

        // A code from the previous 30s step must still verify with window=1.
        $previous = $this->svc->codeAt($secret, $now - 30);
        $this->assertTrue($this->svc->verify($secret, $previous, 1, $now));

        // ...but not two steps out.
        $tooOld = $this->svc->codeAt($secret, $now - 90);
        $this->assertFalse($this->svc->verify($secret, $tooOld, 1, $now));
    }

    public function test_generates_distinct_secrets_and_recovery_codes(): void
    {
        $this->assertNotSame($this->svc->generateSecret(), $this->svc->generateSecret());
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $this->svc->generateSecret());

        $codes = $this->svc->generateRecoveryCodes(8);
        $this->assertCount(8, $codes);
        $this->assertCount(8, array_unique($codes));
        $this->assertMatchesRegularExpression('/^[A-F0-9]{4}-[A-F0-9]{4}$/', $codes[0]);
    }
}
