<?php

namespace App\Libraries\Wifi;

use App\Libraries\Wifi\Contracts\WifiProviderInterface;
use App\Libraries\Wifi\Dto\ProviderCapabilities;
use App\Libraries\Wifi\Http\CurlWifiHttpClient;
use App\Libraries\Wifi\Http\WifiHttpClientInterface;

/**
 * Shared plumbing for concrete adapters. No vendor-specific logic lives here.
 */
abstract class AbstractWifiProvider implements WifiProviderInterface
{
    protected ProviderContext $context;
    protected WifiHttpClientInterface $http;

    public function __construct(ProviderContext $context, ?WifiHttpClientInterface $http = null)
    {
        $this->context = $context;
        $this->http    = $http ?? new CurlWifiHttpClient();
    }

    public function code(): string
    {
        return static::CODE;
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        return $this->context->settings[$key] ?? $default;
    }

    protected function credential(string $key, mixed $default = null): mixed
    {
        return $this->context->credentials[$key] ?? $default;
    }

    protected function db(): \CodeIgniter\Database\BaseConnection
    {
        return \Config\Database::connect();
    }

    protected function capabilities(
        array $supported,
        array $authMethods = [],
        bool $controllerIntegration = false,
        array $notes = [],
    ): ProviderCapabilities {
        return new ProviderCapabilities(
            $this->code(),
            $supported,
            $authMethods,
            $controllerIntegration,
            $notes,
        );
    }

    protected function normalizeMac(?string $mac): ?string
    {
        if ($mac === null || $mac === '') {
            return null;
        }
        $clean = strtolower(preg_replace('/[^0-9a-f]/i', '', $mac) ?? '');
        if (strlen($clean) === 12) {
            return implode(':', str_split($clean, 2));
        }
        return strtolower($mac);
    }

    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
