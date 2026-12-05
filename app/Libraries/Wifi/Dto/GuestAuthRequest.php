<?php

namespace App\Libraries\Wifi\Dto;

/**
 * Everything a provider needs to authorise one guest.
 * Never contains router administrative credentials.
 */
final class GuestAuthRequest
{
    public function __construct(
        public readonly int $restaurantId,
        public readonly int $branchId,
        public readonly string $sessionRef,
        public readonly ?string $deviceMac = null,
        public readonly ?string $deviceIp = null,
        public readonly ?string $deviceName = null,
        public readonly ?string $guestName = null,
        public readonly ?string $guestPhone = null,
        public readonly ?string $voucherCode = null,
        public readonly int $durationMin = 60,
        public readonly array $metadata = [],
    ) {}
}
