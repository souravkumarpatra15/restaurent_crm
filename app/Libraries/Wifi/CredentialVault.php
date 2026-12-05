<?php

namespace App\Libraries\Wifi;

use CodeIgniter\Encryption\EncrypterInterface;

/**
 * Encrypts provider credentials at rest using the application encryption key.
 * Only ciphertext is stored in wifi_credentials.credentials_encrypted.
 */
class CredentialVault
{
    private ?EncrypterInterface $encrypter;

    public function __construct(?EncrypterInterface $encrypter = null)
    {
        $this->encrypter = $encrypter;
    }

    public function encrypt(array $credentials): string
    {
        $plain = json_encode($credentials, JSON_UNESCAPED_SLASHES);
        if ($plain === false) {
            throw new \RuntimeException('Unable to encode Wi-Fi credentials.');
        }

        return base64_encode($this->encrypter()->encrypt($plain));
    }

    public function decrypt(?string $payload): array
    {
        if ($payload === null || $payload === '') {
            return [];
        }

        $raw = base64_decode($payload, true);
        if ($raw === false) {
            throw new \RuntimeException('Stored Wi-Fi credential is not valid base64.');
        }

        $plain = $this->encrypter()->decrypt($raw);
        if (!is_string($plain) || $plain === '') {
            throw new \RuntimeException('Unable to decrypt Wi-Fi credentials.');
        }

        $decoded = json_decode($plain, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Decrypted Wi-Fi credentials are not a JSON object.');
        }

        return $decoded;
    }

    private function encrypter(): EncrypterInterface
    {
        if ($this->encrypter === null) {
            $this->encrypter = service('encrypter');
        }

        return $this->encrypter;
    }
}
