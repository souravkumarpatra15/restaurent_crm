<?php

namespace App\Libraries\Wifi\Dto;

/**
 * Result of a provider authorisation attempt.
 *
 * "Authorised" means the provider accepted the guest record. It does not mean
 * the device has associated with the SSID; the portal must say so explicitly.
 */
final class GuestAuthResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly string $status,
        public readonly ?string $providerSessionId = null,
        public readonly ?string $expiresAt = null,
        public readonly string $message = '',
        public readonly bool $networkEnforced = false,
        public readonly array $raw = [],
    ) {}

    public static function success(
        ?string $providerSessionId,
        ?string $expiresAt,
        string $message = '',
        bool $networkEnforced = false,
        array $raw = [],
    ): self {
        return new self(true, 'active', $providerSessionId, $expiresAt, $message, $networkEnforced, $raw);
    }

    public static function failure(string $message, array $raw = [], string $status = 'failed'): self
    {
        return new self(false, $status, null, null, $message, false, $raw);
    }

    public function toArray(): array
    {
        return [
            'ok'                 => $this->ok,
            'status'             => $this->status,
            'provider_session_id'=> $this->providerSessionId,
            'expires_at'         => $this->expiresAt,
            'message'            => $this->message,
            'network_enforced'   => $this->networkEnforced,
        ];
    }
}
