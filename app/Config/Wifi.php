<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Vendor-neutral Wi-Fi configuration.
 *
 * Adding a provider means adding one entry here and one adapter class. No
 * business service should ever contain `if ($vendor === 'mikrotik')`.
 */
class Wifi extends BaseConfig
{
    public string $defaultProvider = 'voucher';

    /**
     * code => [label, class, requires_credentials]
     *
     * @var array<string, array{label:string, class:class-string, requires_credentials:bool}>
     */
    public array $providers = [
        'voucher' => [
            'label'                => 'DinoviX Voucher (local reference)',
            'class'                => \App\Libraries\Wifi\Providers\VoucherProvider::class,
            'requires_credentials' => false,
        ],
        'radius' => [
            'label'                => 'FreeRADIUS / RADIUS (SQL)',
            'class'                => \App\Libraries\Wifi\Providers\RadiusSqlProvider::class,
            'requires_credentials' => true,
        ],
        'mikrotik' => [
            'label'                => 'MikroTik RouterOS',
            'class'                => \App\Libraries\Wifi\Providers\MikroTikProvider::class,
            'requires_credentials' => true,
        ],
        'unifi' => [
            'label'                => 'Ubiquiti UniFi',
            'class'                => \App\Libraries\Wifi\Providers\UniFiProvider::class,
            'requires_credentials' => true,
        ],
        'omada' => [
            'label'                => 'TP-Link Omada',
            'class'                => \App\Libraries\Wifi\Providers\OmadaProvider::class,
            'requires_credentials' => true,
        ],
    ];

    /** Portal poll interval in seconds (browser side). */
    public int $sessionPollSeconds = 15;

    /** Health result cache lifetime in seconds. */
    public int $healthCacheSeconds = 60;

    /** Connector command delivery window. */
    public int $connectorCommandTtlSeconds = 300;

    /** Maximum delivery attempts before a command is expired. */
    public int $connectorCommandMaxAttempts = 5;

    /** A connector is considered offline after this many seconds without heartbeat. */
    public int $connectorHeartbeatGraceSeconds = 180;

    /** Maximum clock skew accepted on signed connector events. */
    public int $connectorEventSkewSeconds = 300;

    /** Env var holding the server-side pepper mixed into connector secrets. */
    public string $connectorSecretEnv = 'wifi.connector_pepper';
}
