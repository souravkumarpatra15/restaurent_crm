<?php

namespace App\Libraries\Wifi\Dto;

/**
 * Normalised provider session. Fields the provider cannot supply stay null.
 */
final class WifiSession
{
    public function __construct(
        public readonly string $sessionRef,
        public readonly ?string $providerSessionId = null,
        public readonly ?string $deviceMac = null,
        public readonly ?string $deviceIp = null,
        public readonly ?string $deviceName = null,
        public readonly string $status = 'active',
        public readonly ?string $startedAt = null,
        public readonly ?string $expiresAt = null,
        public readonly ?string $lastSeenAt = null,
        public readonly int $bytesIn = 0,
        public readonly int $bytesOut = 0,
        public readonly array $raw = [],
    ) {}

    public function toArray(): array
    {
        return [
            'session_ref'         => $this->sessionRef,
            'provider_session_id' => $this->providerSessionId,
            'device_mac'          => $this->deviceMac,
            'device_ip'           => $this->deviceIp,
            'device_name'         => $this->deviceName,
            'status'              => $this->status,
            'started_at'          => $this->startedAt,
            'expires_at'          => $this->expiresAt,
            'last_seen_at'        => $this->lastSeenAt,
            'bytes_in'            => $this->bytesIn,
            'bytes_out'           => $this->bytesOut,
        ];
    }
}
