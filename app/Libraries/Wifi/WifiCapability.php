<?php

namespace App\Libraries\Wifi;

/**
 * Explicit, provider-reported capabilities.
 *
 * A provider must never claim an operation it cannot perform. The dashboard
 * and portal read these flags instead of assuming feature parity.
 */
enum WifiCapability: string
{
    case TEST_CONNECTION   = 'test_connection';
    case AUTHENTICATE      = 'authenticate';
    case DISCONNECT        = 'disconnect';
    case BLOCK             = 'block';
    case UNBLOCK           = 'unblock';
    case ACTIVE_SESSIONS   = 'active_sessions';
    case SESSION_DETAILS   = 'session_details';
    case USAGE_STATISTICS  = 'usage_statistics';
    case CONTROLLER_HEALTH = 'controller_health';

    /** Human label used by the dashboard. */
    public function label(): string
    {
        return match ($this) {
            self::TEST_CONNECTION   => 'Connection test',
            self::AUTHENTICATE      => 'Guest authentication',
            self::DISCONNECT        => 'Disconnect device',
            self::BLOCK             => 'Block device',
            self::UNBLOCK           => 'Unblock device',
            self::ACTIVE_SESSIONS   => 'Active sessions',
            self::SESSION_DETAILS   => 'Session details',
            self::USAGE_STATISTICS  => 'Usage statistics',
            self::CONTROLLER_HEALTH => 'Controller health',
        };
    }
}
