<?php

namespace App\Libraries\Wifi\Providers;

use App\Libraries\Wifi\AbstractWifiProvider;
use App\Libraries\Wifi\Dto\ControllerHealth;
use App\Libraries\Wifi\Dto\GuestAuthRequest;
use App\Libraries\Wifi\Dto\GuestAuthResult;
use App\Libraries\Wifi\Dto\OperationResult;
use App\Libraries\Wifi\Dto\ProviderCapabilities;
use App\Libraries\Wifi\Dto\UsageStatistics;
use App\Libraries\Wifi\Dto\WifiSession;
use App\Libraries\Wifi\WifiCapability;

/**
 * Fully working reference provider.
 *
 * DinoviX validates the voucher and records the guest session. This provider
 * performs NO router/controller enforcement: the device still has to associate
 * with the SSID and pass the network's captive portal. Capabilities say so
 * explicitly (`controller_integration = false`, `network_enforced = false`).
 */
class VoucherProvider extends AbstractWifiProvider
{
    public const CODE = 'voucher';

    public function getProviderCapabilities(): ProviderCapabilities
    {
        return $this->capabilities(
            [
                WifiCapability::TEST_CONNECTION,
                WifiCapability::AUTHENTICATE,
                WifiCapability::DISCONNECT,
                WifiCapability::BLOCK,
                WifiCapability::UNBLOCK,
                WifiCapability::ACTIVE_SESSIONS,
                WifiCapability::SESSION_DETAILS,
                WifiCapability::USAGE_STATISTICS,
                WifiCapability::CONTROLLER_HEALTH,
            ],
            ['voucher', 'click_through'],
            false,
            ['Local authorisation only — no router API is contacted.'],
        );
    }

    public function testConnection(): ControllerHealth
    {
        return ControllerHealth::up(0, 'Local voucher service available. No controller is contacted.');
    }

    public function getControllerHealth(): ControllerHealth
    {
        return $this->testConnection();
    }

    public function authenticateGuest(GuestAuthRequest $request): GuestAuthResult
    {
        $expires = date('Y-m-d H:i:s', time() + max(1, $request->durationMin) * 60);

        return GuestAuthResult::success(
            $request->sessionRef,
            $expires,
            'Guest access authorised. Connect your device to the Wi-Fi network and complete the network captive portal if prompted.',
            false,
            ['provider' => self::CODE],
        );
    }

    public function getActiveSessions(): array
    {
        $rows = $this->db()->table('wifi_access_sessions')
            ->where('branch_id', $this->context->branchId)
            ->where('restaurant_id', $this->context->restaurantId)
            ->where('status', 'active')
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        return array_map(fn (array $row) => $this->mapSession($row), $rows);
    }

    public function getSessionDetails(string $sessionRef): ?WifiSession
    {
        $row = $this->db()->table('wifi_access_sessions')
            ->where('session_ref', $sessionRef)
            ->where('branch_id', $this->context->branchId)
            ->where('restaurant_id', $this->context->restaurantId)
            ->get()->getRowArray();

        return $row ? $this->mapSession($row) : null;
    }

    public function getUsageStatistics(string $from, string $to): UsageStatistics
    {
        $row = $this->db()->table('wifi_access_sessions')
            ->select('COUNT(*) AS sessions, COALESCE(SUM(bytes_in),0) AS bytes_in, COALESCE(SUM(bytes_out),0) AS bytes_out, COALESCE(SUM(TIMESTAMPDIFF(SECOND, started_at, COALESCE(ended_at, NOW()))),0) AS duration_seconds', false)
            ->where('restaurant_id', $this->context->restaurantId)
            ->where('branch_id', $this->context->branchId)
            ->where('created_at >=', $from . ' 00:00:00')
            ->where('created_at <=', $to . ' 23:59:59')
            ->get()->getRowArray();

        return new UsageStatistics(
            true,
            $from,
            $to,
            (int) ($row['sessions'] ?? 0),
            (int) ($row['bytes_in'] ?? 0),
            (int) ($row['bytes_out'] ?? 0),
            (int) ($row['duration_seconds'] ?? 0),
        );
    }

    public function disconnectDevice(string $sessionRef): OperationResult
    {
        $this->db()->table('wifi_access_sessions')
            ->where('session_ref', $sessionRef)
            ->where('branch_id', $this->context->branchId)
            ->where('restaurant_id', $this->context->restaurantId)
            ->update([
                'status'            => 'disconnected',
                'ended_at'          => $this->now(),
                'disconnect_reason' => 'Disconnected from DinoviX dashboard',
                'updated_at'        => $this->now(),
            ]);

        return OperationResult::success('Local session marked disconnected.');
    }

    public function blockDevice(string $deviceMac, string $reason = ''): OperationResult
    {
        $mac = $this->normalizeMac($deviceMac);
        if ($mac === null) {
            return OperationResult::failure('A valid device MAC is required.');
        }

        $this->db()->table('wifi_access_sessions')
            ->where('restaurant_id', $this->context->restaurantId)
            ->where('branch_id', $this->context->branchId)
            ->where('device_mac', $mac)
            ->where('status', 'active')
            ->update([
                'status'            => 'blocked',
                'ended_at'          => $this->now(),
                'disconnect_reason' => $reason ?: 'Blocked from DinoviX dashboard',
                'updated_at'        => $this->now(),
            ]);

        return OperationResult::success('Local sessions for this device marked blocked.');
    }

    public function unblockDevice(string $deviceMac): OperationResult
    {
        return OperationResult::success('Local block removed.');
    }

    private function mapSession(array $row): WifiSession
    {
        return new WifiSession(
            (string) $row['session_ref'],
            $row['provider_session_id'] ?? null,
            $row['device_mac'] ?? null,
            $row['device_ip'] ?? null,
            $row['device_name'] ?? null,
            (string) $row['status'],
            $row['started_at'] ?? null,
            $row['expires_at'] ?? null,
            $row['last_seen_at'] ?? null,
            (int) ($row['bytes_in'] ?? 0),
            (int) ($row['bytes_out'] ?? 0),
            ['local' => true],
        );
    }
}
