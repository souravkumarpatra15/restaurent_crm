<?php

namespace App\Libraries\Wifi\Contracts;

use App\Libraries\Wifi\Dto\GuestAuthRequest;
use App\Libraries\Wifi\Dto\GuestAuthResult;

interface WifiAuthenticationInterface
{
    /**
     * Authorise a guest with the provider. Must not claim the device has
     * joined the Wi-Fi network unless the provider actually enforced it.
     */
    public function authenticateGuest(GuestAuthRequest $request): GuestAuthResult;
}
