<?php

namespace App\Libraries\Wifi\Contracts;

use App\Libraries\Wifi\Dto\UsageStatistics;
use App\Libraries\Wifi\Dto\WifiSession;

interface WifiAccountingInterface
{
    /** @return array<int, WifiSession> */
    public function getActiveSessions(): array;

    public function getSessionDetails(string $sessionRef): ?WifiSession;

    public function getUsageStatistics(string $from, string $to): UsageStatistics;
}
