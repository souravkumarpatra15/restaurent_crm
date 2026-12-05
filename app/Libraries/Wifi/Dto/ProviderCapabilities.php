<?php

namespace App\Libraries\Wifi\Dto;

use App\Libraries\Wifi\WifiCapability;

/**
 * Immutable capability report returned by every provider.
 */
final class ProviderCapabilities
{
    /**
     * @param array<int, WifiCapability> $supported
     * @param array<int, string>         $authMethods
     */
    public function __construct(
        public readonly string $providerCode,
        public readonly array $supported = [],
        public readonly array $authMethods = [],
        public readonly bool $controllerIntegration = false,
        public readonly array $notes = [],
    ) {}

    public function supports(WifiCapability $capability): bool
    {
        return in_array($capability, $this->supported, true);
    }

    public function supportsAuthMethod(string $method): bool
    {
        return in_array($method, $this->authMethods, true);
    }

    public function toArray(): array
    {
        $all = [];
        foreach (WifiCapability::cases() as $case) {
            $all[$case->value] = $this->supports($case);
        }

        return [
            'provider_code'          => $this->providerCode,
            'capabilities'           => $all,
            'auth_methods'           => $this->authMethods,
            'controller_integration' => $this->controllerIntegration,
            'notes'                  => $this->notes,
        ];
    }
}
