<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class DatiSensibiliCipher
{
    private string $encryptionKey;
    private string $legacyKey;
    private ?string $previousEncryptionKey;

    public function __construct(
        #[Autowire('%env(APP_ENCRYPTION_KEY)%')] string $encryptionSecret,
        #[Autowire('%env(APP_SECRET)%')] string $legacySecret,
    ) {
        $this->encryptionKey = hash('sha256', $encryptionSecret, true);
        $this->legacyKey = hash('sha256', $legacySecret, true);
        $this->previousEncryptionKey = null;
    }

    public function encrypt(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $nonce = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($value, 'aes-256-gcm', $this->encryptionKey, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($ciphertext === false) {
            throw new \RuntimeException('Impossibile cifrare il dato riservato.');
        }

        return base64_encode($nonce.$tag.$ciphertext);
    }

    public function decrypt(?string $encoded): ?string
    {
        if ($encoded === null) {
            return null;
        }

        $payload = base64_decode($encoded, true);
        if ($payload === false || strlen($payload) < 28) {
            throw new \RuntimeException('Il dato riservato cifrato non è valido.');
        }

        $nonce = substr($payload, 0, 12);
        $tag = substr($payload, 12, 16);
        $ciphertext = substr($payload, 28);
        $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $this->encryptionKey, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($plaintext === false && $this->previousEncryptionKey !== null && !hash_equals($this->encryptionKey, $this->previousEncryptionKey)) {
            $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $this->previousEncryptionKey, OPENSSL_RAW_DATA, $nonce, $tag);
        }
        if ($plaintext === false && !hash_equals($this->encryptionKey, $this->legacyKey)) {
            $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $this->legacyKey, OPENSSL_RAW_DATA, $nonce, $tag);
        }
        if ($plaintext === false) {
            throw new \RuntimeException('Impossibile decifrare il dato riservato o verificarne l’integrità.');
        }

        return $plaintext;
    }

    public function hasPreviousEncryptionKey(): bool
    {
        return $this->previousEncryptionKey !== null;
    }

    public function index(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return hash_hmac('sha256', strtoupper(preg_replace('/\s+/', '', $value) ?? $value), $this->legacyKey);
    }
}






