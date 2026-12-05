<?php

namespace App\Services\Wifi;

use App\Libraries\Wifi\Contracts\WifiProviderInterface;
use App\Libraries\Wifi\Dto\ControllerHealth;
use App\Libraries\Wifi\Dto\GuestAuthRequest;
use App\Libraries\Wifi\Dto\ProviderCapabilities;
use App\Libraries\Wifi\Dto\UsageStatistics;
use App\Libraries\Wifi\ProviderContext;
use App\Libraries\Wifi\ProviderRegistry;
use App\Libraries\Wifi\WifiCapability;
use App\Libraries\Wifi\WifiProviderException;

/**
 * Vendor-neutral guest Wi-Fi orchestration.
 *
 * Owns eligibility, local session state, provider selection, expiry,
 * idempotent accounting and audit. It never talks to a router directly and
 * never invents a successful connection.
 */
class WifiSessionService
{
    private ProviderRegistry $registry;
    private WifiSettingsService $settings;
    private VoucherService $vouchers;
    private WifiAudit $audit;

    public function __construct(
        ?ProviderRegistry $registry = null,
        ?WifiSettingsService $settings = null,
        ?VoucherService $vouchers = null,
        ?WifiAudit $audit = null,
    ) {
        $this->registry = $registry ?? new ProviderRegistry();
        $this->settings = $settings ?? new WifiSettingsService();
        $this->vouchers = $vouchers ?? new VoucherService();
        $this->audit    = $audit ?? new WifiAudit();
    }

    public function settings(int $restaurantId, int $branchId): array
    {
        return $this->settings->get($restaurantId, $branchId);
    }

    public function provider(array $settings, int $restaurantId, int $branchId): WifiProviderInterface
    {
        $code = (string) ($settings['provider_code'] ?? $this->registry->defaultCode());
        $credentials = $this->settings->credentials($restaurantId, $branchId, $code);

        return $this->registry->make($code, new ProviderContext(
            $restaurantId,
            $branchId,
            $settings,
            $credentials,
        ));
    }

    public function capabilities(array $settings, int $restaurantId, int $branchId): ProviderCapabilities
    {
        try {
            return $this->provider($settings, $restaurantId, $branchId)->getProviderCapabilities();
        } catch (\Throwable $e) {
            return new ProviderCapabilities((string) ($settings['provider_code'] ?? ''), [], [], false, [$e->getMessage()]);
        }
    }

    /**
     * @return array{allowed:bool, code:string, reason:string}
     */
    public function eligibility(int $restaurantId, int $branchId, array $settings, ?string $deviceMac = null): array
    {
        if ((int) ($settings['is_enabled'] ?? 0) !== 1) {
            return ['allowed' => false, 'code' => 'disabled', 'reason' => 'Guest Wi-Fi is not enabled at this branch.'];
        }

        $code = (string) ($settings['provider_code'] ?? '');
        if (!$this->registry->exists($code)) {
            return ['allowed' => false, 'code' => 'provider_missing', 'reason' => 'No Wi-Fi provider is configured for this branch.'];
        }

        $caps = $this->capabilities($settings, $restaurantId, $branchId);
        if (!$caps->supports(WifiCapability::AUTHENTICATE)) {
            return ['allowed' => false, 'code' => 'auth_unsupported', 'reason' => 'This provider handles guest sign-in in its own portal. Ask staff for the network login.'];
        }

        $mac = $this->normalizeMac($deviceMac);
        $db  = \Config\Database::connect();

        if ($mac !== null) {
            $blocked = $db->table('wifi_blocked_devices')
                ->where('restaurant_id', $restaurantId)
                ->where('branch_id', $branchId)
                ->where('device_mac', $mac)
                ->where('is_active', 1)
                ->countAllResults();
            if ($blocked > 0) {
                return ['allowed' => false, 'code' => 'blocked', 'reason' => 'This device has been blocked by the restaurant.'];
            }
        }

        $active = $db->table('wifi_access_sessions')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->countAllResults();

        if ($active >= (int) ($settings['max_concurrent_connections'] ?? 50)) {
            return ['allowed' => false, 'code' => 'capacity', 'reason' => 'The guest Wi-Fi is at capacity. Please ask staff for help.'];
        }

        if ($mac !== null) {
            $deviceActive = $db->table('wifi_access_sessions')
                ->where('restaurant_id', $restaurantId)
                ->where('branch_id', $branchId)
                ->where('device_mac', $mac)
                ->where('status', 'active')
                ->countAllResults();

            if ($deviceActive >= (int) ($settings['per_device_limit'] ?? 1)) {
                return ['allowed' => false, 'code' => 'device_limit', 'reason' => 'This device already has an active Wi-Fi session.'];
            }

            if (($settings['reconnection_policy'] ?? 'limited') === 'deny') {
                $today = $db->table('wifi_access_sessions')
                    ->where('restaurant_id', $restaurantId)
                    ->where('branch_id', $branchId)
                    ->where('device_mac', $mac)
                    ->where('created_at >=', date('Y-m-d') . ' 00:00:00')
                    ->countAllResults();
                if ($today > 0) {
                    return ['allowed' => false, 'code' => 'reconnect_denied', 'reason' => 'Reconnection is not allowed for this device today.'];
                }
            }

            $dailyLimit = (int) ($settings['daily_time_limit_min'] ?? 0);
            if ($dailyLimit > 0) {
                $seconds = (int) ($db->query(
                    'SELECT COALESCE(SUM(TIMESTAMPDIFF(SECOND, started_at, COALESCE(ended_at, NOW()))),0) AS s
                       FROM wifi_access_sessions
                      WHERE restaurant_id = ? AND branch_id = ? AND device_mac = ? AND created_at >= ?',
                    [$restaurantId, $branchId, $mac, date('Y-m-d') . ' 00:00:00']
                )->getRowArray()['s'] ?? 0);

                if ($seconds >= $dailyLimit * 60) {
                    return ['allowed' => false, 'code' => 'daily_limit', 'reason' => 'This device has reached its daily Wi-Fi time limit.'];
                }
            }
        }

        return ['allowed' => true, 'code' => 'ok', 'reason' => ''];
    }

    /**
     * Create a local session, then ask the selected provider to authorise it.
     *
     * @return array{ok:bool, code:string, message:string, session:array|null, provider:array|null, capabilities:array}
     */
    public function startSession(
        int $restaurantId,
        int $branchId,
        array $settings,
        GuestAuthRequest $request,
        ?int $voucherId = null,
    ): array {
        $db       = \Config\Database::connect();
        $now      = date('Y-m-d H:i:s');
        $duration = max(1, (int) ($settings['session_duration_min'] ?? 60));
        $ref      = $request->sessionRef !== '' ? $request->sessionRef : $this->newRef();

        $request = new GuestAuthRequest(
            $restaurantId,
            $branchId,
            $ref,
            $this->normalizeMac($request->deviceMac),
            $request->deviceIp,
            $request->deviceName,
            $request->guestName,
            $request->guestPhone,
            $request->voucherCode,
            $duration,
            $request->metadata,
        );

        $caps = $this->capabilities($settings, $restaurantId, $branchId);

        $db->table('wifi_access_sessions')->insert([
            'restaurant_id'       => $restaurantId,
            'branch_id'           => $branchId,
            'table_id'            => $request->metadata['table_id'] ?? null,
            'provider_code'       => (string) ($settings['provider_code'] ?? ''),
            'session_ref'         => $ref,
            'device_mac'          => $request->deviceMac,
            'device_ip'           => $request->deviceIp,
            'device_name'         => $request->deviceName,
            'guest_name'          => $request->guestName,
            'guest_phone'         => $request->guestPhone,
            'auth_method'         => (string) ($settings['auth_type'] ?? 'voucher'),
            'status'              => 'pending',
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
        $sessionId = (int) $db->insertID();

        try {
            $provider = $this->provider($settings, $restaurantId, $branchId);
            $result   = $provider->authenticateGuest($request);
        } catch (\Throwable $e) {
            $db->table('wifi_access_sessions')->where('id', $sessionId)->update([
                'status'            => 'failed',
                'disconnect_reason' => mb_substr($e->getMessage(), 0, 255),
                'updated_at'        => $now,
            ]);
            $this->audit->log($restaurantId, $branchId, 'session.failed', ['reason' => $e->getMessage()], 'wifi_session', $sessionId);
            return ['ok' => false, 'code' => 'provider_error', 'message' => 'The Wi-Fi service is temporarily unavailable. Please try again.', 'session' => null, 'provider' => null, 'capabilities' => $caps->toArray()];
        }

        if (!$result->ok) {
            $db->table('wifi_access_sessions')->where('id', $sessionId)->update([
                'status'            => 'failed',
                'disconnect_reason' => mb_substr($result->message, 0, 255),
                'updated_at'        => $now,
            ]);
            $this->recordEvent($restaurantId, $branchId, $sessionId, $ref . ':failed', 'session.failed', [
                'message' => $result->message,
            ]);
            $this->audit->log($restaurantId, $branchId, 'session.failed', ['message' => $result->message], 'wifi_session', $sessionId);

            return ['ok' => false, 'code' => 'auth_failed', 'message' => $result->message ?: 'Guest authorisation failed.', 'session' => null, 'provider' => $result->toArray(), 'capabilities' => $caps->toArray()];
        }

        // Consume a voucher only after the provider accepted the guest.
        if ($voucherId !== null && !$this->vouchers->consume($voucherId)) {
            try {
                $provider->disconnectDevice($ref);
            } catch (\Throwable $e) {
                // best effort
            }
            $db->table('wifi_access_sessions')->where('id', $sessionId)->update([
                'status'            => 'failed',
                'disconnect_reason' => 'Voucher was already used',
                'updated_at'        => $now,
            ]);
            return ['ok' => false, 'code' => 'voucher_used', 'message' => 'This voucher has already been used.', 'session' => null, 'provider' => $result->toArray(), 'capabilities' => $caps->toArray()];
        }

        $expiresAt = $result->expiresAt ?: date('Y-m-d H:i:s', time() + $duration * 60);

        $db->table('wifi_access_sessions')->where('id', $sessionId)->update([
            'status'              => 'active',
            'provider_session_id' => $result->providerSessionId,
            'started_at'          => $now,
            'expires_at'          => $expiresAt,
            'last_seen_at'        => $now,
            'updated_at'          => $now,
        ]);

        $session = $db->table('wifi_access_sessions')->where('id', $sessionId)->get()->getRowArray();

        $this->recordEvent($restaurantId, $branchId, $sessionId, $ref . ':started', 'session.started', [
            'provider_code' => $settings['provider_code'] ?? '',
            'network_enforced' => $result->networkEnforced,
        ]);
        $this->audit->log($restaurantId, $branchId, 'session.started', [
            'provider_code'   => $settings['provider_code'] ?? '',
            'auth_method'     => $settings['auth_type'] ?? '',
            'network_enforced'=> $result->networkEnforced,
        ], 'wifi_session', $sessionId);

        return [
            'ok'          => true,
            'code'        => 'ok',
            'message'     => $result->message,
            'session'     => $session,
            'provider'    => $result->toArray(),
            'capabilities'=> $caps->toArray(),
        ];
    }

    public function sessionByRef(int $restaurantId, int $branchId, string $ref): ?array
    {
        return \Config\Database::connect()->table('wifi_access_sessions s')
            ->select('s.*, t.table_number, b.name AS branch_name')
            ->join('tables t', 't.id = s.table_id', 'left')
            ->join('branches b', 'b.id = s.branch_id', 'left')
            ->where('s.restaurant_id', $restaurantId)
            ->where('s.branch_id', $branchId)
            ->where('s.session_ref', $ref)
            ->get()->getRowArray();
    }

    public function activeSessions(int $restaurantId, int $branchId): array
    {
        return \Config\Database::connect()->table('wifi_access_sessions s')
            ->select('s.*, t.table_number')
            ->join('tables t', 't.id = s.table_id', 'left')
            ->where('s.restaurant_id', $restaurantId)
            ->where('s.branch_id', $branchId)
            ->where('s.status', 'active')
            ->orderBy('s.id', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Dashboard statistics. Every number comes from real rows; unsupported
     * provider usage is reported separately, never fabricated.
     *
     * @return array<string, mixed>
     */
    public function stats(int $restaurantId, int $branchId, string $from, string $to, array $filters = []): array
    {
        $db = \Config\Database::connect();

        $base = fn () => $db->table('wifi_access_sessions s')
            ->where('s.restaurant_id', $restaurantId)
            ->where('s.branch_id', $branchId)
            ->where('s.created_at >=', $from . ' 00:00:00')
            ->where('s.created_at <=', $to . ' 23:59:59');

        $connected = $db->table('wifi_access_sessions')
            ->where('restaurant_id', $restaurantId)->where('branch_id', $branchId)
            ->where('status', 'active')->countAllResults();

        $total = $base()->countAllResults();
        $expired = $base()->where('s.status', 'expired')->countAllResults();

        $blocked = $db->table('wifi_blocked_devices')
            ->where('restaurant_id', $restaurantId)->where('branch_id', $branchId)
            ->where('is_active', 1)->countAllResults();

        $usage = $db->table('wifi_access_sessions')
            ->select('COALESCE(SUM(bytes_in),0) AS bytes_in, COALESCE(SUM(bytes_out),0) AS bytes_out', false)
            ->where('restaurant_id', $restaurantId)->where('branch_id', $branchId)
            ->where('created_at >=', $from . ' 00:00:00')
            ->where('created_at <=', $to . ' 23:59:59')
            ->get()->getRowArray();

        $sessionsQuery = $db->table('wifi_access_sessions s')
            ->select('s.*, t.table_number')
            ->join('tables t', 't.id = s.table_id', 'left')
            ->where('s.restaurant_id', $restaurantId)
            ->where('s.branch_id', $branchId)
            ->where('s.created_at >=', $from . ' 00:00:00')
            ->where('s.created_at <=', $to . ' 23:59:59');

        if (!empty($filters['status']) && in_array($filters['status'], ['pending', 'active', 'expired', 'disconnected', 'blocked', 'failed', 'unavailable'], true)) {
            $sessionsQuery->where('s.status', $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $sessionsQuery->groupStart()
                ->like('s.device_mac', $search)
                ->orLike('s.device_name', $search)
                ->orLike('s.guest_name', $search)
                ->orLike('s.device_ip', $search)
                ->orLike('s.session_ref', $search)
                ->orLike('t.table_number', $search)
                ->groupEnd();
        }

        $sessions = $sessionsQuery->orderBy('s.id', 'DESC')->limit(300)->get()->getResultArray();

        $daily = $db->table('wifi_access_sessions')
            ->select('DATE(created_at) AS day, COUNT(*) AS connections', false)
            ->where('restaurant_id', $restaurantId)->where('branch_id', $branchId)
            ->where('created_at >=', date('Y-m-d', strtotime('-6 days')) . ' 00:00:00')
            ->groupBy('DATE(created_at)')
            ->orderBy('day', 'ASC')
            ->get()->getResultArray();

        return [
            'connected'          => $connected,
            'total_connections'  => $total,
            'expired_sessions'   => $expired,
            'blocked_devices'    => $blocked,
            'bytes_in'           => (int) ($usage['bytes_in'] ?? 0),
            'bytes_out'          => (int) ($usage['bytes_out'] ?? 0),
            'sessions'           => $sessions,
            'daily'              => $daily,
            'from'               => $from,
            'to'                 => $to,
        ];
    }

    public function health(array $settings, int $restaurantId, int $branchId): ControllerHealth
    {
        try {
            return $this->provider($settings, $restaurantId, $branchId)->getControllerHealth();
        } catch (WifiProviderException $e) {
            return ControllerHealth::down($e->getMessage());
        } catch (\Throwable $e) {
            return ControllerHealth::down('Health check failed: ' . $e->getMessage());
        }
    }

    public function usage(array $settings, int $restaurantId, int $branchId, string $from, string $to): UsageStatistics
    {
        try {
            return $this->provider($settings, $restaurantId, $branchId)->getUsageStatistics($from, $to);
        } catch (\Throwable $e) {
            return UsageStatistics::unsupported($from, $to, $e->getMessage());
        }
    }

    public function disconnect(int $restaurantId, int $branchId, array $session, ?int $actorId = null): array
    {
        $settings = $this->settings($restaurantId, $branchId);
        try {
            $provider = $this->provider($settings, $restaurantId, $branchId);
        } catch (\Throwable $e) {
            return ['ok' => false, 'supported' => false, 'message' => $e->getMessage()];
        }

        if (!$provider->getProviderCapabilities()->supports(WifiCapability::DISCONNECT)) {
            return ['ok' => false, 'supported' => false, 'message' => 'This provider does not support disconnecting devices.'];
        }

        $result = $provider->disconnectDevice((string) $session['session_ref']);
        if (!$result->ok) {
            return ['ok' => false, 'supported' => true, 'message' => $result->message];
        }

        \Config\Database::connect()->table('wifi_access_sessions')->where('id', $session['id'])->update([
            'status'            => 'disconnected',
            'ended_at'          => date('Y-m-d H:i:s'),
            'disconnect_reason' => 'Disconnected by staff',
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        $this->recordEvent($restaurantId, $branchId, (int) $session['id'], $session['session_ref'] . ':admin-disconnect', 'session.disconnected', []);
        $this->audit->log($restaurantId, $branchId, 'session.disconnected', [], 'wifi_session', (int) $session['id'], $actorId);

        return ['ok' => true, 'supported' => true, 'message' => $result->message];
    }

    public function block(int $restaurantId, int $branchId, string $mac, string $reason = '', ?int $actorId = null): array
    {
        $mac = $this->normalizeMac($mac);
        if ($mac === null) {
            return ['ok' => false, 'supported' => true, 'message' => 'A valid device MAC is required.'];
        }

        $settings = $this->settings($restaurantId, $branchId);
        try {
            $provider = $this->provider($settings, $restaurantId, $branchId);
        } catch (\Throwable $e) {
            return ['ok' => false, 'supported' => false, 'message' => $e->getMessage()];
        }

        if (!$provider->getProviderCapabilities()->supports(WifiCapability::BLOCK)) {
            return ['ok' => false, 'supported' => false, 'message' => 'This provider does not support blocking devices.'];
        }

        $result = $provider->blockDevice($mac, $reason);
        if (!$result->ok) {
            return ['ok' => false, 'supported' => true, 'message' => $result->message];
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $existing = $db->table('wifi_blocked_devices')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('device_mac', $mac)
            ->get()->getRowArray();

        if ($existing) {
            $db->table('wifi_blocked_devices')->where('id', $existing['id'])->update([
                'reason'       => mb_substr($reason, 0, 255),
                'blocked_by'   => $actorId,
                'blocked_at'   => $now,
                'unblocked_at' => null,
                'is_active'    => 1,
                'updated_at'   => $now,
            ]);
        } else {
            $db->table('wifi_blocked_devices')->insert([
                'restaurant_id' => $restaurantId,
                'branch_id'     => $branchId,
                'device_mac'    => $mac,
                'reason'        => mb_substr($reason, 0, 255),
                'blocked_by'    => $actorId,
                'blocked_at'    => $now,
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        $db->table('wifi_access_sessions')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('device_mac', $mac)
            ->where('status', 'active')
            ->update([
                'status'            => 'blocked',
                'ended_at'          => $now,
                'disconnect_reason' => $reason ?: 'Blocked by staff',
                'updated_at'        => $now,
            ]);

        $this->audit->log($restaurantId, $branchId, 'device.blocked', ['mac' => $mac, 'reason' => $reason], 'wifi_device', null, $actorId);

        return ['ok' => true, 'supported' => true, 'message' => $result->message];
    }

    public function unblock(int $restaurantId, int $branchId, string $mac, ?int $actorId = null): array
    {
        $mac = $this->normalizeMac($mac);
        if ($mac === null) {
            return ['ok' => false, 'supported' => true, 'message' => 'A valid device MAC is required.'];
        }

        $settings = $this->settings($restaurantId, $branchId);
        try {
            $provider = $this->provider($settings, $restaurantId, $branchId);
        } catch (\Throwable $e) {
            return ['ok' => false, 'supported' => false, 'message' => $e->getMessage()];
        }

        if (!$provider->getProviderCapabilities()->supports(WifiCapability::UNBLOCK)) {
            return ['ok' => false, 'supported' => false, 'message' => 'This provider does not support unblocking devices.'];
        }

        $result = $provider->unblockDevice($mac);
        if (!$result->ok) {
            return ['ok' => false, 'supported' => true, 'message' => $result->message];
        }

        \Config\Database::connect()->table('wifi_blocked_devices')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('device_mac', $mac)
            ->update(['is_active' => 0, 'unblocked_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);

        $this->audit->log($restaurantId, $branchId, 'device.unblocked', ['mac' => $mac], 'wifi_device', null, $actorId);

        return ['ok' => true, 'supported' => true, 'message' => $result->message];
    }

    /** Expire active sessions whose time is up. Returns rows changed. */
    public function expireDue(?int $branchId = null): int
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $builder = $db->table('wifi_access_sessions s')
            ->select('s.*')
            ->join('wifi_settings ws', 'ws.restaurant_id = s.restaurant_id AND ws.branch_id = s.branch_id', 'left')
            ->where('s.status', 'active')
            ->where('s.expires_at IS NOT NULL', null, false)
            ->where('s.expires_at <', $now)
            ->where('(ws.auto_expire IS NULL OR ws.auto_expire = 1)', null, false)
            ->limit(500);

        if ($branchId !== null) {
            $builder->where('s.branch_id', $branchId);
        }

        $rows = $builder->get()->getResultArray();
        $count = 0;
        foreach ($rows as $row) {
            $db->table('wifi_access_sessions')->where('id', $row['id'])->update([
                'status'            => 'expired',
                'ended_at'          => $now,
                'disconnect_reason' => 'Session duration reached',
                'updated_at'        => $now,
            ]);
            $this->recordEvent((int) $row['restaurant_id'], (int) $row['branch_id'], (int) $row['id'], $row['session_ref'] . ':expired', 'session.expired', [
                'expires_at' => $row['expires_at'],
            ]);
            $this->audit->log((int) $row['restaurant_id'], (int) $row['branch_id'], 'session.expired', [], 'wifi_session', (int) $row['id']);
            $count++;
        }

        return $count;
    }

    /**
     * Reconcile local active sessions with the provider.
     * If the controller is unreachable, statuses are left untouched and the
     * caller is told the controller is unavailable.
     */
    public function reconcile(int $restaurantId, int $branchId): array
    {
        $settings = $this->settings($restaurantId, $branchId);
        try {
            $provider = $this->provider($settings, $restaurantId, $branchId);
        } catch (\Throwable $e) {
            return ['ok' => false, 'code' => 'provider_unavailable', 'message' => $e->getMessage()];
        }

        $caps = $provider->getProviderCapabilities();
        if (!$caps->supports(WifiCapability::ACTIVE_SESSIONS)) {
            return ['ok' => false, 'code' => 'unsupported', 'message' => 'This provider does not expose active sessions.'];
        }

        $health = $provider->getControllerHealth();
        if ($health->reachable === false) {
            return ['ok' => false, 'code' => 'controller_unavailable', 'message' => $health->message];
        }

        $providerSessions = $provider->getActiveSessions();
        $byRef = [];
        foreach ($providerSessions as $ps) {
            $byRef[$ps->sessionRef] = $ps;
        }

        $db = \Config\Database::connect();
        $local = $db->table('wifi_access_sessions')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->get()->getResultArray();

        $updated = 0;
        $closed  = 0;
        foreach ($local as $row) {
            if (isset($byRef[$row['session_ref']])) {
                $ps = $byRef[$row['session_ref']];
                $db->table('wifi_access_sessions')->where('id', $row['id'])->update([
                    'bytes_in'     => max((int) $row['bytes_in'], $ps->bytesIn),
                    'bytes_out'    => max((int) $row['bytes_out'], $ps->bytesOut),
                    'last_seen_at' => $ps->lastSeenAt ?: date('Y-m-d H:i:s'),
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
                $updated++;
            } else {
                $db->table('wifi_access_sessions')->where('id', $row['id'])->update([
                    'status'            => 'disconnected',
                    'ended_at'          => date('Y-m-d H:i:s'),
                    'disconnect_reason' => 'Not present on controller during reconciliation',
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);
                $this->recordEvent($restaurantId, $branchId, (int) $row['id'], $row['session_ref'] . ':reconciled-closed', 'session.reconciled', []);
                $closed++;
            }
        }

        return ['ok' => true, 'code' => 'ok', 'updated' => $updated, 'closed' => $closed, 'provider_sessions' => count($providerSessions)];
    }

    /**
     * Idempotent accounting event ingestion.
     *
     * @return array{ok:bool, duplicate:bool, message:string}
     */
    public function handleAccountingEvent(int $restaurantId, int $branchId, array $event): array
    {
        $eventKey  = (string) ($event['event_key'] ?? '');
        $eventType = (string) ($event['event_type'] ?? 'accounting');
        $sessionRef = (string) ($event['session_ref'] ?? '');

        if ($eventKey === '' || $sessionRef === '') {
            return ['ok' => false, 'duplicate' => false, 'message' => 'event_key and session_ref are required.'];
        }

        $session = $this->sessionByRef($restaurantId, $branchId, $sessionRef);
        if (!$session) {
            return ['ok' => false, 'duplicate' => false, 'message' => 'Unknown session_ref for this branch.'];
        }

        $fresh = $this->recordEvent($restaurantId, $branchId, (int) $session['id'], $eventKey, $eventType, $event);
        if (!$fresh) {
            return ['ok' => true, 'duplicate' => true, 'message' => 'Event already processed.'];
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $bytesIn  = max(0, (int) ($event['bytes_in'] ?? $session['bytes_in']));
        $bytesOut = max(0, (int) ($event['bytes_out'] ?? $session['bytes_out']));

        $update = [
            'bytes_in'     => $bytesIn,
            'bytes_out'    => $bytesOut,
            'last_seen_at' => $now,
            'updated_at'   => $now,
        ];

        if (in_array($eventType, ['stop', 'accounting.stop', 'session.stop'], true)) {
            $update['status']   = 'disconnected';
            $update['ended_at'] = $event['ended_at'] ?? $now;
            $update['disconnect_reason'] = 'Accounting stop received';
        }

        $db->table('wifi_access_sessions')->where('id', $session['id'])->update($update);

        $recordedAt = $event['recorded_at'] ?? $now;
        $db->table('wifi_usage_logs')->ignore(true)->insert([
            'restaurant_id'    => $restaurantId,
            'branch_id'        => $branchId,
            'session_id'       => (int) $session['id'],
            'recorded_at'      => $recordedAt,
            'bytes_in'         => $bytesIn,
            'bytes_out'        => $bytesOut,
            'duration_seconds' => max(0, (int) ($event['duration_seconds'] ?? 0)),
            'source'           => 'accounting',
            'created_at'       => $now,
        ]);

        return ['ok' => true, 'duplicate' => false, 'message' => 'Event recorded.'];
    }

    private function recordEvent(int $restaurantId, int $branchId, ?int $sessionId, string $eventKey, string $type, array $payload): bool
    {
        $db = \Config\Database::connect();
        $db->table('wifi_session_events')->ignore(true)->insert([
            'restaurant_id' => $restaurantId,
            'branch_id'     => $branchId,
            'session_id'    => $sessionId,
            'event_key'     => mb_substr($eventKey, 0, 191),
            'event_type'    => $type,
            'source'        => 'dinovix',
            'payload_json'  => $payload ? json_encode($payload, JSON_UNESCAPED_SLASHES) : null,
            'processed_at'  => date('Y-m-d H:i:s'),
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        return $db->affectedRows() === 1;
    }

    private function newRef(): string
    {
        return 'wfs_' . bin2hex(random_bytes(16));
    }

    private function normalizeMac(?string $mac): ?string
    {
        if ($mac === null || trim($mac) === '') {
            return null;
        }
        $clean = strtolower(preg_replace('/[^0-9a-f]/i', '', $mac) ?? '');
        if (strlen($clean) === 12) {
            return implode(':', str_split($clean, 2));
        }
        return null;
    }
}
