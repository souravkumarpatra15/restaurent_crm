<?php

namespace App\Libraries\Wifi\Contracts;

use App\Libraries\Wifi\Dto\ProviderCapabilities;

/**
 * Composite contract every adapter implements.
 *
 * Business code depends on this interface and on ProviderCapabilities — never
 * on a concrete router vendor.
 */
interface WifiProviderInterface extends
    WifiAuthenticationInterface,
    WifiAccountingInterface,
    WifiDeviceManagementInterface,
    WifiControllerHealthInterface
{
    public function getProviderCapabilities(): ProviderCapabilities;

    /** Stable provider code, e.g. "mikrotik". */
    public function code(): string;
}
