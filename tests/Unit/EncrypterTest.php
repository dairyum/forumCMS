<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Core\Encrypter;
use PHPUnit\Framework\TestCase;

final class EncrypterTest extends TestCase
{
    private function encrypter(): Encrypter
    {
        return new Encrypter(new Config(base_path('config')));
    }

    public function testRoundTrip(): void
    {
        $encrypter = $this->encrypter();
        $payload = $encrypter->encrypt('super-secret-totp');

        $this->assertStringStartsWith('v1.', $payload);
        $this->assertSame('super-secret-totp', $encrypter->decrypt($payload));
        $this->assertNotSame($payload, $encrypter->encrypt('super-secret-totp'));
    }

    public function testTamperingFails(): void
    {
        $this->expectException(\RuntimeException::class);
        $encrypter = $this->encrypter();
        $payload = $encrypter->encrypt('secret');
        $encrypter->decrypt(substr($payload, 0, -4) . 'AAAA');
    }
}
