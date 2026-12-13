<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Totp;
use PHPUnit\Framework\TestCase;

final class TotpTest extends TestCase
{
    public function testCurrentCodeVerifies(): void
    {
        $totp = new Totp();
        $secret = $totp->generateSecret();
        $code = $totp->currentCode($secret);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue($totp->verify($secret, $code));
    }

    public function testWrongCodeFails(): void
    {
        $totp = new Totp();
        $secret = $totp->generateSecret();

        $this->assertFalse($totp->verify($secret, 'abcdef'));
        $this->assertFalse($totp->verify($secret, '123'));
    }

    public function testProvisioningUri(): void
    {
        $totp = new Totp();
        $uri = $totp->provisioningUri('JBSWY3DPEHPK3PXP', 'admin@example.com', 'NexusForum');

        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString('secret=JBSWY3DPEHPK3PXP', $uri);
    }

    public function testRecoveryCodes(): void
    {
        $codes = (new Totp())->generateRecoveryCodes(4);

        $this->assertCount(4, $codes);
        $this->assertNotSame($codes[0], $codes[1]);
        $this->assertMatchesRegularExpression('/^[A-F0-9]{5}-[A-F0-9]{5}$/', $codes[0]);
    }
}
