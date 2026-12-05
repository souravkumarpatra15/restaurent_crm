<?php

namespace App\Libraries\Wifi;

use App\Libraries\Wifi\Contracts\WifiProviderInterface;
use Config\Wifi as WifiConfig;

/**
 * Config-driven provider registry.
 *
 * Selection happens here and in wifi_settings.provider_code. Controllers and
 * services must never branch on a vendor name.
 */
class ProviderRegistry
{
    public function __construct(private ?WifiConfig $config = null)
    {
        $this->config ??= config('Wifi');
    }

    /** @return array<int, string> */
    public function codes(): array
    {
        return array_keys($this->config->providers);
    }

    /**
     * Safe metadata for dashboards (no credentials, no instantiation).
     *
     * @return array<int, array{code:string,label:string,driver:string,requires_credentials:bool}>
     */
    public function describe(): array
    {
        $out = [];
        foreach ($this->config->providers as $code => $meta) {
            $out[] = [
                'code'                 => $code,
                'label'                => $meta['label'] ?? $code,
                'driver'               => $meta['class'] ?? '',
                'requires_credentials' => (bool) ($meta['requires_credentials'] ?? true),
            ];
        }
        return $out;
    }

    public function exists(string $code): bool
    {
        return isset($this->config->providers[$code]);
    }

    public function make(string $code, ProviderContext $context): WifiProviderInterface
    {
        if (!$this->exists($code)) {
            throw new WifiProviderException("Unknown Wi-Fi provider '{$code}'.");
        }

        $class = $this->config->providers[$code]['class'] ?? '';
        if ($class === '' || !class_exists($class)) {
            throw new WifiProviderException("Wi-Fi provider '{$code}' has no valid driver class.");
        }

        $provider = new $class($context);
        if (!$provider instanceof WifiProviderInterface) {
            throw new WifiProviderException("Wi-Fi driver '{$class}' does not implement WifiProviderInterface.");
        }

        return $provider;
    }

    public function defaultCode(): string
    {
        return $this->config->defaultProvider;
    }
}
