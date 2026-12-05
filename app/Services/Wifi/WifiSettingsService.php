<?php

namespace App\Services\Wifi;

use App\Libraries\Wifi\CredentialVault;

/**
 * Branch-scoped Wi-Fi settings and encrypted provider credentials.
 */
class WifiSettingsService
{
    public const DEFAULTS = [
        'is_enabled'                  => 0,
        'ssid'                        => '',
        'provider_code'               => 'voucher',
        'session_duration_min'        => 60,
        'max_concurrent_connections'  => 50,
        'per_device_limit'            => 1,
        'reconnection_policy'         => 'limited',
        'speed_limit_down_kbps'       => null,
        'speed_limit_up_kbps'         => null,
        'daily_time_limit_min'        => null,
        'auth_type'                   => 'voucher',
        'voucher_policy'              => 'one_time',
        'terms_text'                  => '',
        'privacy_text'                => '',
        'auto_expire'                 => 1,
    ];

    private CredentialVault $vault;

    public function __construct(?CredentialVault $vault = null)
    {
        $this->vault = $vault ?? new CredentialVault();
    }

    public function get(int $restaurantId, int $branchId): array
    {
        $row = \Config\Database::connect()->table('wifi_settings')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->get()->getRowArray();

        return array_merge(self::DEFAULTS, $row ?: []);
    }

    public function save(int $restaurantId, int $branchId, array $input): array
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $data = [
            'is_enabled'                  => !empty($input['is_enabled']) ? 1 : 0,
            'ssid'                        => mb_substr(trim((string) ($input['ssid'] ?? '')), 0, 100),
            'provider_code'               => preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($input['provider_code'] ?? 'voucher'))) ?: 'voucher',
            'session_duration_min'        => max(1, min(1440, (int) ($input['session_duration_min'] ?? 60))),
            'max_concurrent_connections'  => max(1, min(10000, (int) ($input['max_concurrent_connections'] ?? 50))),
            'per_device_limit'            => max(1, min(20, (int) ($input['per_device_limit'] ?? 1))),
            'reconnection_policy'         => in_array($input['reconnection_policy'] ?? '', ['allow', 'deny', 'limited'], true) ? $input['reconnection_policy'] : 'limited',
            'speed_limit_down_kbps'       => $this->nullableInt($input['speed_limit_down_kbps'] ?? null),
            'speed_limit_up_kbps'         => $this->nullableInt($input['speed_limit_up_kbps'] ?? null),
            'daily_time_limit_min'        => $this->nullableInt($input['daily_time_limit_min'] ?? null),
            'auth_type'                   => in_array($input['auth_type'] ?? '', ['voucher', 'radius', 'click_through', 'provider_managed'], true) ? $input['auth_type'] : 'voucher',
            'voucher_policy'              => in_array($input['voucher_policy'] ?? '', ['one_time', 'multi_use', 'time_limited'], true) ? $input['voucher_policy'] : 'one_time',
            'terms_text'                  => trim((string) ($input['terms_text'] ?? '')),
            'privacy_text'                => trim((string) ($input['privacy_text'] ?? '')),
            'auto_expire'                 => !empty($input['auto_expire']) ? 1 : 0,
            'updated_at'                  => $now,
        ];

        $exists = $db->table('wifi_settings')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->countAllResults();

        if ($exists) {
            $db->table('wifi_settings')
                ->where('restaurant_id', $restaurantId)
                ->where('branch_id', $branchId)
                ->update($data);
        } else {
            $data['restaurant_id'] = $restaurantId;
            $data['branch_id']     = $branchId;
            $data['created_at']    = $now;
            $db->table('wifi_settings')->insert($data);
        }

        return $this->get($restaurantId, $branchId);
    }

    /** @return array<string, mixed> */
    public function credentials(int $restaurantId, int $branchId, string $providerCode): array
    {
        $row = \Config\Database::connect()->table('wifi_credentials')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('provider_code', $providerCode)
            ->where('is_active', 1)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        if (!$row) {
            return [];
        }

        try {
            return $this->vault->decrypt($row['credentials_encrypted'] ?? null);
        } catch (\Throwable $e) {
            log_message('error', 'Wi-Fi credential decryption failed: ' . $e->getMessage());
            return [];
        }
    }

    public function saveCredentials(int $restaurantId, int $branchId, string $providerCode, array $credentials, string $label = 'default'): void
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $payload = [
            'restaurant_id'         => $restaurantId,
            'branch_id'             => $branchId,
            'provider_code'         => $providerCode,
            'label'                 => $label !== '' ? $label : 'default',
            'credentials_encrypted' => $this->vault->encrypt($credentials),
            'is_active'             => 1,
            'updated_at'            => $now,
        ];

        $existing = $db->table('wifi_credentials')
            ->where('branch_id', $branchId)
            ->where('provider_code', $providerCode)
            ->where('label', $payload['label'])
            ->get()->getRowArray();

        if ($existing) {
            $db->table('wifi_credentials')->where('id', $existing['id'])->update($payload);
        } else {
            $payload['created_at'] = $now;
            $db->table('wifi_credentials')->insert($payload);
        }
    }

    public function markCredentialTest(int $restaurantId, int $branchId, string $providerCode, bool $ok, string $message): void
    {
        \Config\Database::connect()->table('wifi_credentials')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('provider_code', $providerCode)
            ->update([
                'last_tested_at'    => date('Y-m-d H:i:s'),
                'last_test_status'  => $ok ? 'ok' : 'failed',
                'last_test_message' => mb_substr($message, 0, 255),
                'updated_at'        => date('Y-m-d H:i:s'),
            ]);
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $n = (int) $value;
        return $n > 0 ? $n : null;
    }
}
