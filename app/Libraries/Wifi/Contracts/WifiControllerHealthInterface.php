<?php

namespace App\Libraries\Wifi\Contracts;

use App\Libraries\Wifi\Dto\ControllerHealth;

interface WifiControllerHealthInterface
{
    /** Non-destructive connectivity test. */
    public function testConnection(): ControllerHealth;

    public function getControllerHealth(): ControllerHealth;
}
