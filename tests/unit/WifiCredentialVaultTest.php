<?php

use App\Libraries\Wifi\CredentialVault;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Credentials must never be stored in plaintext.
 *
 * @internal
 */
final class WifiCredentialVaultTest extends CIUnitTestCase
{
    public function testRoundTripKeepsSecretsOutOfCiphertext(): void
    {
        $vault = new CredentialVault();

        $payload = [
            'base_url' => 'https://192.168.88.1',
            'username' => 'api-user',
            'password' => 'super-secret-router-password',
        ];

        $cipher = $vault->encrypt($payload);

        $this->assertNotSame('', $cipher);
        $this->assertStringNotContainsString('super-secret-router-password', $cipher);
        $this->assertStringNotContainsString('api-user', $cipher);
        $this->assertSame($payload, $vault->decrypt($cipher));
    }

    public function testEmptyPayloadDecryptsToEmptyArray(): void
    {
        $this->assertSame([], (new CredentialVault())->decrypt(null));
        $this->assertSame([], (new CredentialVault())->decrypt(''));
    }

    public function testInvalidCiphertextIsRejected(): void
    {
        $this->expectException(\Throwable::class);
        (new CredentialVault())->decrypt('not-valid-base64-or-ciphertext');
    }
}
