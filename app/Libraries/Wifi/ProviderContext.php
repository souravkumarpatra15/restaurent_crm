<?php

namespace App\Libraries\Wifi;

/**
 * Runtime context handed to a provider. Credentials are already decrypted and
 * are never written to logs or returned to the browser.
 */
final class ProviderContext
{
    public function __construct(
        public readonly int $restaurantId,
        public readonly int $branchId,
        public readonly array $settings = [],
        public readonly array $credentials = [],
        public readonly array $options = [],
    ) {}
}
