<?php

namespace App\Libraries\Wifi\Contracts;

use App\Libraries\Wifi\Dto\OperationResult;

interface WifiDeviceManagementInterface
{
    public function disconnectDevice(string $sessionRef): OperationResult;

    public function blockDevice(string $deviceMac, string $reason = ''): OperationResult;

    public function unblockDevice(string $deviceMac): OperationResult;
}
