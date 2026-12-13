<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Authenticated symmetric encryption for secrets at rest (TOTP seeds,
 * recovery codes). AES-256-GCM with a key derived from APP_KEY.
 */
final class Encrypter
{
    private string $key;

    public function __construct(Config $config)
    {
        $raw = (string) $config->get('app.key', '');

        if ($raw === '') {
            throw new RuntimeException('APP_KEY is not configured.');
        }

        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);

            if ($decoded === false) {
                throw new RuntimeException('APP_KEY is invalid.');
            }

            $raw = $decoded;
        }

        $this->key = hash('sha256', $raw, true);
    }

    public function encrypt(string $plaintext): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);

        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed.');
        }

        return 'v1.' . base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $payload): string
    {
        if (!str_starts_with($payload, 'v1.')) {
            throw new RuntimeException('Unsupported ciphertext format.');
        }

        $binary = base64_decode(substr($payload, 3), true);

        if ($binary === false || strlen($binary) < 28) {
            throw new RuntimeException('Invalid ciphertext.');
        }

        $iv = substr($binary, 0, 12);
        $tag = substr($binary, 12, 16);
        $ciphertext = substr($binary, 28);

        $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($plaintext === false) {
            throw new RuntimeException('Decryption failed.');
        }

        return $plaintext;
    }
}
